<?php

namespace Workdo\Zatca\Services;

use App\Models\Invoice;
use App\Models\User;
use Workdo\Zatca\Entities\ZatcaSettings;
use Workdo\Zatca\Entities\ZatcaInvoice;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use DOMDocument;
use DateTime;
use DateTimeZone;

class ZatcaService
{
    protected $settings;
    protected $invoice;
    protected $zatcaInvoice;

    public function __construct(ZatcaSettings $settings = null)
    {
        $this->settings = $settings;
    }

    /**
     * Set the settings
     */
    public function setSettings(ZatcaSettings $settings): self
    {
        $this->settings = $settings;
        return $this;
    }

    /**
     * Process and submit an invoice to ZATCA
     */
    public function processInvoice(Invoice $invoice, string $invoiceType = 'invoice'): array
    {
        try {
            $this->invoice = $invoice;

            // Get or create ZATCA settings
            if (!$this->settings) {
                $this->settings = ZatcaSettings::getSettings($invoice->workspace, $invoice->created_by);
            }

            if (!$this->settings || !$this->settings->isConfigured()) {
                return [
                    'success' => false,
                    'message' => 'ZATCA settings not configured properly',
                ];
            }

            // Check if already submitted
            $existingZatcaInvoice = ZatcaInvoice::findByInvoice($invoice->id, $invoiceType);
            if ($existingZatcaInvoice && $existingZatcaInvoice->isSubmitted()) {
                return [
                    'success' => false,
                    'message' => 'Invoice already submitted to ZATCA',
                    'zatca_invoice' => $existingZatcaInvoice,
                ];
            }

            // Create or get ZATCA invoice record
            $this->zatcaInvoice = $existingZatcaInvoice ?? $this->createZatcaInvoice($invoice, $invoiceType);

            // Generate XML
            $xml = $this->generateInvoiceXml();

            // Sign XML
            $signedXml = $this->signXml($xml);

            // Generate invoice hash
            $invoiceHash = $this->generateInvoiceHash($signedXml);

            // Generate QR code
            $qrCode = $this->generateQrCode();

            // Update ZATCA invoice with XML and hash
            $this->zatcaInvoice->update([
                'signed_xml' => $signedXml,
                'invoice_hash' => $invoiceHash,
                'qr_code' => $qrCode,
            ]);

            // Submit to ZATCA
            $response = $this->submitToZatca($signedXml);

            // Update settings with new hash
            $this->settings->updatePreviousHash($invoiceHash);

            return $response;

        } catch (\Exception $e) {
            Log::error('ZATCA Invoice Processing Error: ' . $e->getMessage(), [
                'invoice_id' => $invoice->id,
                'trace' => $e->getTraceAsString(),
            ]);

            if (isset($this->zatcaInvoice)) {
                $this->zatcaInvoice->markAsError($e->getMessage());
            }

            return [
                'success' => false,
                'message' => 'Error processing invoice: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Create ZATCA invoice record
     */
    protected function createZatcaInvoice(Invoice $invoice, string $invoiceType): ZatcaInvoice
    {
        $counter = $this->settings->incrementCounter();
        
        return ZatcaInvoice::create([
            'invoice_id' => $invoice->id,
            'invoice_type' => $invoiceType,
            'workspace_id' => $invoice->workspace,
            'created_by' => $invoice->created_by,
            'uuid' => Str::uuid()->toString(),
            'invoice_counter' => $counter,
            'invoice_type_code' => ZatcaInvoice::TYPE_TAX_INVOICE,
            'invoice_subtype' => $this->determineInvoiceSubtype($invoice),
            'previous_invoice_hash' => $this->settings->previous_invoice_hash ?? $this->getInitialHash(),
            'status' => ZatcaInvoice::STATUS_PENDING,
        ]);
    }

    /**
     * Determine if B2B or B2C
     */
    protected function determineInvoiceSubtype(Invoice $invoice): string
    {
        $customer = User::find($invoice->user_id);
        
        // If customer has VAT number, it's B2B
        if ($customer && !empty($customer->vat_number)) {
            return ZatcaInvoice::SUBTYPE_B2B;
        }
        
        return ZatcaInvoice::SUBTYPE_B2C;
    }

    /**
     * Get initial hash for first invoice
     */
    protected function getInitialHash(): string
    {
        return base64_encode(hash('sha256', '0', true));
    }

    /**
     * Generate UBL 2.1 XML for the invoice
     */
    public function generateInvoiceXml(): string
    {
        $invoice = $this->invoice;
        $settings = $this->settings;
        $zatcaInvoice = $this->zatcaInvoice;

        $issueDate = new DateTime($invoice->issue_date);
        $issueTime = $issueDate->format('H:i:s');
        $issueDateStr = $issueDate->format('Y-m-d');

        // Calculate totals
        $lineItems = $this->prepareLineItems();
        $taxTotal = $this->calculateTaxTotal();
        $subTotal = $invoice->getSubTotal();
        $totalDiscount = $invoice->getTotalDiscount();
        $grandTotal = $invoice->getTotal();

        // Build XML
        $xml = new DOMDocument('1.0', 'UTF-8');
        $xml->formatOutput = true;

        // Create root Invoice element with namespaces
        $invoiceEl = $xml->createElementNS('urn:oasis:names:specification:ubl:schema:xsd:Invoice-2', 'Invoice');
        $invoiceEl->setAttribute('xmlns:cac', 'urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2');
        $invoiceEl->setAttribute('xmlns:cbc', 'urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2');
        $invoiceEl->setAttribute('xmlns:ext', 'urn:oasis:names:specification:ubl:schema:xsd:CommonExtensionComponents-2');
        $xml->appendChild($invoiceEl);

        // UBL Extensions (for signature)
        $extEl = $xml->createElement('ext:UBLExtensions');
        $ext1 = $xml->createElement('ext:UBLExtension');
        $extContent = $xml->createElement('ext:ExtensionContent');
        $ext1->appendChild($extContent);
        $extEl->appendChild($ext1);
        $invoiceEl->appendChild($extEl);

        // Profile ID
        $this->addElement($xml, $invoiceEl, 'cbc:ProfileID', 'reporting:1.0');

        // Invoice ID
        $this->addElement($xml, $invoiceEl, 'cbc:ID', Invoice::invoiceNumberFormat($invoice->invoice_id, $invoice->created_by, $invoice->workspace));

        // UUID
        $this->addElement($xml, $invoiceEl, 'cbc:UUID', $zatcaInvoice->uuid);

        // Issue Date and Time
        $this->addElement($xml, $invoiceEl, 'cbc:IssueDate', $issueDateStr);
        $this->addElement($xml, $invoiceEl, 'cbc:IssueTime', $issueTime);

        // Invoice Type Code
        $invoiceTypeEl = $this->addElement($xml, $invoiceEl, 'cbc:InvoiceTypeCode', $zatcaInvoice->invoice_type_code);
        $invoiceTypeEl->setAttribute('name', $zatcaInvoice->invoice_subtype);

        // Document Currency
        $this->addElement($xml, $invoiceEl, 'cbc:DocumentCurrencyCode', 'SAR');
        $this->addElement($xml, $invoiceEl, 'cbc:TaxCurrencyCode', 'SAR');

        // Invoice Counter (ICV)
        $additionalDocRef1 = $this->addAggregate($xml, $invoiceEl, 'cac:AdditionalDocumentReference');
        $this->addElement($xml, $additionalDocRef1, 'cbc:ID', 'ICV');
        $this->addElement($xml, $additionalDocRef1, 'cbc:UUID', (string)$zatcaInvoice->invoice_counter);

        // Previous Invoice Hash (PIH)
        $additionalDocRef2 = $this->addAggregate($xml, $invoiceEl, 'cac:AdditionalDocumentReference');
        $this->addElement($xml, $additionalDocRef2, 'cbc:ID', 'PIH');
        $attachmentEl = $this->addAggregate($xml, $additionalDocRef2, 'cac:Attachment');
        $embeddedDoc = $this->addElement($xml, $attachmentEl, 'cbc:EmbeddedDocumentBinaryObject', $zatcaInvoice->previous_invoice_hash);
        $embeddedDoc->setAttribute('mimeCode', 'text/plain');

        // Supplier (Seller) Party
        $supplierParty = $this->addAggregate($xml, $invoiceEl, 'cac:AccountingSupplierParty');
        $party = $this->addAggregate($xml, $supplierParty, 'cac:Party');
        
        // Party Identification (VAT)
        $partyId = $this->addAggregate($xml, $party, 'cac:PartyIdentification');
        $idEl = $this->addElement($xml, $partyId, 'cbc:ID', $settings->vat_registration_number);
        $idEl->setAttribute('schemeID', 'VAT');

        // Postal Address
        $postalAddress = $this->addAggregate($xml, $party, 'cac:PostalAddress');
        $this->addElement($xml, $postalAddress, 'cbc:StreetName', $settings->street_name ?? '');
        $this->addElement($xml, $postalAddress, 'cbc:BuildingNumber', $settings->building_number ?? '');
        $this->addElement($xml, $postalAddress, 'cbc:CitySubdivisionName', $settings->district ?? '');
        $this->addElement($xml, $postalAddress, 'cbc:CityName', $settings->city ?? '');
        $this->addElement($xml, $postalAddress, 'cbc:PostalZone', $settings->postal_code ?? '');
        $country = $this->addAggregate($xml, $postalAddress, 'cac:Country');
        $this->addElement($xml, $country, 'cbc:IdentificationCode', $settings->country_code ?? 'SA');

        // Party Tax Scheme
        $partyTaxScheme = $this->addAggregate($xml, $party, 'cac:PartyTaxScheme');
        $this->addElement($xml, $partyTaxScheme, 'cbc:CompanyID', $settings->vat_registration_number);
        $taxScheme = $this->addAggregate($xml, $partyTaxScheme, 'cac:TaxScheme');
        $this->addElement($xml, $taxScheme, 'cbc:ID', 'VAT');

        // Party Legal Entity
        $legalEntity = $this->addAggregate($xml, $party, 'cac:PartyLegalEntity');
        $this->addElement($xml, $legalEntity, 'cbc:RegistrationName', $settings->seller_name);

        // Customer (Buyer) Party
        $this->addCustomerParty($xml, $invoiceEl, $invoice);

        // Payment Means
        $paymentMeans = $this->addAggregate($xml, $invoiceEl, 'cac:PaymentMeans');
        $this->addElement($xml, $paymentMeans, 'cbc:PaymentMeansCode', '10'); // Cash

        // Tax Total
        $taxTotalEl = $this->addAggregate($xml, $invoiceEl, 'cac:TaxTotal');
        $taxAmountEl = $this->addElement($xml, $taxTotalEl, 'cbc:TaxAmount', number_format($taxTotal, 2, '.', ''));
        $taxAmountEl->setAttribute('currencyID', 'SAR');

        // Add tax subtotals
        $this->addTaxSubtotals($xml, $taxTotalEl, $lineItems);

        // Legal Monetary Total
        $legalMonetaryTotal = $this->addAggregate($xml, $invoiceEl, 'cac:LegalMonetaryTotal');
        $lineExtEl = $this->addElement($xml, $legalMonetaryTotal, 'cbc:LineExtensionAmount', number_format($subTotal, 2, '.', ''));
        $lineExtEl->setAttribute('currencyID', 'SAR');
        $taxExclEl = $this->addElement($xml, $legalMonetaryTotal, 'cbc:TaxExclusiveAmount', number_format($subTotal - $totalDiscount, 2, '.', ''));
        $taxExclEl->setAttribute('currencyID', 'SAR');
        $taxInclEl = $this->addElement($xml, $legalMonetaryTotal, 'cbc:TaxInclusiveAmount', number_format($grandTotal, 2, '.', ''));
        $taxInclEl->setAttribute('currencyID', 'SAR');
        $allowanceEl = $this->addElement($xml, $legalMonetaryTotal, 'cbc:AllowanceTotalAmount', number_format($totalDiscount, 2, '.', ''));
        $allowanceEl->setAttribute('currencyID', 'SAR');
        $payableEl = $this->addElement($xml, $legalMonetaryTotal, 'cbc:PayableAmount', number_format($grandTotal, 2, '.', ''));
        $payableEl->setAttribute('currencyID', 'SAR');

        // Invoice Lines
        $this->addInvoiceLines($xml, $invoiceEl, $lineItems);

        return $xml->saveXML();
    }

    /**
     * Add element to XML
     */
    protected function addElement(DOMDocument $xml, $parent, string $name, string $value = ''): \DOMElement
    {
        $element = $xml->createElement($name, htmlspecialchars($value));
        $parent->appendChild($element);
        return $element;
    }

    /**
     * Add aggregate element
     */
    protected function addAggregate(DOMDocument $xml, $parent, string $name): \DOMElement
    {
        $element = $xml->createElement($name);
        $parent->appendChild($element);
        return $element;
    }

    /**
     * Prepare line items
     */
    protected function prepareLineItems(): array
    {
        $items = [];
        foreach ($this->invoice->items as $item) {
            $taxes = Invoice::tax($item->tax);
            $taxRate = 0;
            $taxAmount = 0;
            
            foreach ($taxes as $tax) {
                if ($tax) {
                    $taxRate += $tax->rate;
                    $taxAmount += Invoice::taxRate($tax->rate, $item->price, $item->quantity, $item->discount);
                }
            }

            $lineTotal = ($item->price * $item->quantity) - $item->discount;

            $items[] = [
                'id' => $item->id,
                'name' => $item->name ?? 'Product',
                'quantity' => $item->quantity,
                'price' => $item->price,
                'discount' => $item->discount,
                'tax_rate' => $taxRate,
                'tax_amount' => $taxAmount,
                'line_total' => $lineTotal,
            ];
        }
        return $items;
    }

    /**
     * Calculate total tax
     */
    protected function calculateTaxTotal(): float
    {
        return $this->invoice->getTotalTax();
    }

    /**
     * Add customer party to XML
     */
    protected function addCustomerParty(DOMDocument $xml, $invoiceEl, Invoice $invoice): void
    {
        $customer = User::find($invoice->user_id);
        
        $customerParty = $this->addAggregate($xml, $invoiceEl, 'cac:AccountingCustomerParty');
        $party = $this->addAggregate($xml, $customerParty, 'cac:Party');

        // Party Identification
        if ($customer && !empty($customer->vat_number)) {
            $partyId = $this->addAggregate($xml, $party, 'cac:PartyIdentification');
            $idEl = $this->addElement($xml, $partyId, 'cbc:ID', $customer->vat_number);
            $idEl->setAttribute('schemeID', 'VAT');
        }

        // Postal Address
        $postalAddress = $this->addAggregate($xml, $party, 'cac:PostalAddress');
        $this->addElement($xml, $postalAddress, 'cbc:StreetName', $customer->address ?? '');
        $this->addElement($xml, $postalAddress, 'cbc:CityName', $customer->city ?? '');
        $this->addElement($xml, $postalAddress, 'cbc:PostalZone', $customer->postal_code ?? '00000');
        $country = $this->addAggregate($xml, $postalAddress, 'cac:Country');
        $this->addElement($xml, $country, 'cbc:IdentificationCode', 'SA');

        // Party Tax Scheme
        if ($customer && !empty($customer->vat_number)) {
            $partyTaxScheme = $this->addAggregate($xml, $party, 'cac:PartyTaxScheme');
            $this->addElement($xml, $partyTaxScheme, 'cbc:CompanyID', $customer->vat_number);
            $taxScheme = $this->addAggregate($xml, $partyTaxScheme, 'cac:TaxScheme');
            $this->addElement($xml, $taxScheme, 'cbc:ID', 'VAT');
        }

        // Party Legal Entity
        $legalEntity = $this->addAggregate($xml, $party, 'cac:PartyLegalEntity');
        $this->addElement($xml, $legalEntity, 'cbc:RegistrationName', $customer->name ?? 'Customer');
    }

    /**
     * Add tax subtotals
     */
    protected function addTaxSubtotals(DOMDocument $xml, $taxTotalEl, array $lineItems): void
    {
        $taxGroups = [];
        foreach ($lineItems as $item) {
            $rate = $item['tax_rate'];
            if (!isset($taxGroups[$rate])) {
                $taxGroups[$rate] = [
                    'taxable_amount' => 0,
                    'tax_amount' => 0,
                ];
            }
            $taxGroups[$rate]['taxable_amount'] += $item['line_total'];
            $taxGroups[$rate]['tax_amount'] += $item['tax_amount'];
        }

        foreach ($taxGroups as $rate => $group) {
            $taxSubtotal = $this->addAggregate($xml, $taxTotalEl, 'cac:TaxSubtotal');
            
            $taxableEl = $this->addElement($xml, $taxSubtotal, 'cbc:TaxableAmount', number_format($group['taxable_amount'], 2, '.', ''));
            $taxableEl->setAttribute('currencyID', 'SAR');
            
            $taxAmtEl = $this->addElement($xml, $taxSubtotal, 'cbc:TaxAmount', number_format($group['tax_amount'], 2, '.', ''));
            $taxAmtEl->setAttribute('currencyID', 'SAR');

            $taxCategory = $this->addAggregate($xml, $taxSubtotal, 'cac:TaxCategory');
            $this->addElement($xml, $taxCategory, 'cbc:ID', $rate > 0 ? 'S' : 'Z');
            $this->addElement($xml, $taxCategory, 'cbc:Percent', number_format($rate, 2, '.', ''));
            $taxScheme = $this->addAggregate($xml, $taxCategory, 'cac:TaxScheme');
            $this->addElement($xml, $taxScheme, 'cbc:ID', 'VAT');
        }
    }

    /**
     * Add invoice lines
     */
    protected function addInvoiceLines(DOMDocument $xml, $invoiceEl, array $lineItems): void
    {
        $lineNumber = 1;
        foreach ($lineItems as $item) {
            $invoiceLine = $this->addAggregate($xml, $invoiceEl, 'cac:InvoiceLine');
            
            $this->addElement($xml, $invoiceLine, 'cbc:ID', (string)$lineNumber);
            
            $qtyEl = $this->addElement($xml, $invoiceLine, 'cbc:InvoicedQuantity', number_format($item['quantity'], 2, '.', ''));
            $qtyEl->setAttribute('unitCode', 'PCE');

            $lineExtEl = $this->addElement($xml, $invoiceLine, 'cbc:LineExtensionAmount', number_format($item['line_total'], 2, '.', ''));
            $lineExtEl->setAttribute('currencyID', 'SAR');

            // Tax Total for line
            $lineTaxTotal = $this->addAggregate($xml, $invoiceLine, 'cac:TaxTotal');
            $lineTaxAmtEl = $this->addElement($xml, $lineTaxTotal, 'cbc:TaxAmount', number_format($item['tax_amount'], 2, '.', ''));
            $lineTaxAmtEl->setAttribute('currencyID', 'SAR');
            $this->addElement($xml, $lineTaxTotal, 'cbc:RoundingAmount', number_format($item['line_total'] + $item['tax_amount'], 2, '.', ''));

            // Item
            $itemEl = $this->addAggregate($xml, $invoiceLine, 'cac:Item');
            $this->addElement($xml, $itemEl, 'cbc:Name', $item['name']);
            
            $classifiedTax = $this->addAggregate($xml, $itemEl, 'cac:ClassifiedTaxCategory');
            $this->addElement($xml, $classifiedTax, 'cbc:ID', $item['tax_rate'] > 0 ? 'S' : 'Z');
            $this->addElement($xml, $classifiedTax, 'cbc:Percent', number_format($item['tax_rate'], 2, '.', ''));
            $taxScheme = $this->addAggregate($xml, $classifiedTax, 'cac:TaxScheme');
            $this->addElement($xml, $taxScheme, 'cbc:ID', 'VAT');

            // Price
            $priceEl = $this->addAggregate($xml, $invoiceLine, 'cac:Price');
            $priceAmtEl = $this->addElement($xml, $priceEl, 'cbc:PriceAmount', number_format($item['price'], 2, '.', ''));
            $priceAmtEl->setAttribute('currencyID', 'SAR');

            $lineNumber++;
        }
    }

    /**
     * Sign the XML document
     */
    public function signXml(string $xml): string
    {
        // For Phase 2, we need to sign the XML with the certificate
        // This is a simplified version - in production, use proper XML-DSIG
        
        if (empty($this->settings->certificate) || empty($this->settings->private_key)) {
            return $xml;
        }

        try {
            $dom = new DOMDocument();
            $dom->loadXML($xml);

            // Get the hash of the invoice
            $invoiceHash = base64_encode(hash('sha256', $xml, true));

            // Create signature value using private key
            $privateKey = openssl_pkey_get_private($this->settings->private_key);
            if ($privateKey) {
                $signature = '';
                openssl_sign($invoiceHash, $signature, $privateKey, OPENSSL_ALGO_SHA256);
                $signatureValue = base64_encode($signature);

                // Find UBLExtensions and add signature
                $extensions = $dom->getElementsByTagName('UBLExtensions')->item(0);
                if ($extensions) {
                    $extensionContent = $extensions->getElementsByTagName('ExtensionContent')->item(0);
                    if ($extensionContent) {
                        // Add simplified signature info
                        $sigEl = $dom->createElement('sig:UBLDocumentSignatures');
                        $sigEl->setAttribute('xmlns:sig', 'urn:oasis:names:specification:ubl:schema:xsd:CommonSignatureComponents-2');
                        $sigEl->setAttribute('xmlns:sac', 'urn:oasis:names:specification:ubl:schema:xsd:SignatureAggregateComponents-2');
                        $sigEl->setAttribute('xmlns:sbc', 'urn:oasis:names:specification:ubl:schema:xsd:SignatureBasicComponents-2');
                        
                        $signatureInfo = $dom->createElement('sac:SignatureInformation');
                        $sigId = $dom->createElement('cbc:ID', 'urn:oasis:names:specification:ubl:signature:1');
                        $signatureInfo->appendChild($sigId);
                        
                        $sigEl->appendChild($signatureInfo);
                        $extensionContent->appendChild($sigEl);
                    }
                }

                return $dom->saveXML();
            }
        } catch (\Exception $e) {
            Log::error('XML Signing Error: ' . $e->getMessage());
        }

        return $xml;
    }

    /**
     * Generate invoice hash
     */
    public function generateInvoiceHash(string $xml): string
    {
        return base64_encode(hash('sha256', $xml, true));
    }

    /**
     * Generate QR code for the invoice
     */
    public function generateQrCode(): string
    {
        return Zatca::QRCODE($this->invoice->id) ?? '';
    }

    /**
     * Submit invoice to ZATCA
     */
    public function submitToZatca(string $signedXml): array
    {
        $isB2B = $this->zatcaInvoice->invoice_subtype === ZatcaInvoice::SUBTYPE_B2B;
        
        // B2B requires clearance, B2C requires reporting
        $endpoint = $isB2B ? '/invoices/clearance/single' : '/invoices/reporting/single';
        
        $url = $this->settings->getApiBaseUrl() . $endpoint;

        try {
            // Prepare request body
            $requestBody = [
                'invoiceHash' => $this->zatcaInvoice->invoice_hash,
                'uuid' => $this->zatcaInvoice->uuid,
                'invoice' => base64_encode($signedXml),
            ];

            // Get credentials
            $username = $this->settings->security_token ?? '';
            $password = $this->settings->secret_key ?? '';

            if ($this->settings->api_mode === 'production') {
                $username = $this->settings->production_csid ?? $username;
                $password = $this->settings->production_secret ?? $password;
            }

            $response = Http::withHeaders([
                'Accept' => 'application/json',
                'Accept-Language' => 'en',
                'Accept-Version' => 'V2',
                'Content-Type' => 'application/json',
            ])
            ->withBasicAuth($username, $password)
            ->timeout(30)
            ->post($url, $requestBody);

            $responseData = $response->json();

            if ($response->successful()) {
                if ($isB2B) {
                    $this->zatcaInvoice->markAsCleared(json_encode($responseData));
                } else {
                    $this->zatcaInvoice->markAsReported(json_encode($responseData));
                }

                // Update QR code if returned
                if (isset($responseData['clearedInvoice'])) {
                    $this->zatcaInvoice->update([
                        'signed_xml' => base64_decode($responseData['clearedInvoice']),
                    ]);
                }

                return [
                    'success' => true,
                    'message' => $isB2B ? 'Invoice cleared successfully' : 'Invoice reported successfully',
                    'data' => $responseData,
                    'zatca_invoice' => $this->zatcaInvoice,
                ];
            } else {
                $errors = $responseData['validationResults']['errorMessages'] ?? [$response->body()];
                $this->zatcaInvoice->markAsRejected($errors, json_encode($responseData));

                return [
                    'success' => false,
                    'message' => 'ZATCA submission failed',
                    'errors' => $errors,
                    'data' => $responseData,
                    'zatca_invoice' => $this->zatcaInvoice,
                ];
            }

        } catch (\Exception $e) {
            Log::error('ZATCA API Error: ' . $e->getMessage());
            $this->zatcaInvoice->markAsError($e->getMessage());

            return [
                'success' => false,
                'message' => 'ZATCA API Error: ' . $e->getMessage(),
                'zatca_invoice' => $this->zatcaInvoice,
            ];
        }
    }

    /**
     * Generate CSR for ZATCA onboarding
     */
    public function generateCsr(array $data): array
    {
        try {
            // Generate private key
            $privateKey = openssl_pkey_new([
                'private_key_bits' => 2048,
                'private_key_type' => OPENSSL_KEYTYPE_EC,
                'curve_name' => 'secp256k1',
            ]);

            if (!$privateKey) {
                // Fallback to RSA
                $privateKey = openssl_pkey_new([
                    'private_key_bits' => 2048,
                    'private_key_type' => OPENSSL_KEYTYPE_RSA,
                ]);
            }

            openssl_pkey_export($privateKey, $privateKeyPem);

            // CSR Distinguished Name
            $dn = [
                'CN' => $data['common_name'] ?? $this->settings->seller_name,
                'OU' => $data['organization_unit'] ?? $this->settings->vat_registration_number,
                'O' => $data['organization'] ?? $this->settings->seller_name,
                'C' => 'SA',
            ];

            // Generate CSR
            $csr = openssl_csr_new($dn, $privateKey, [
                'digest_alg' => 'sha256',
            ]);

            openssl_csr_export($csr, $csrPem);

            return [
                'success' => true,
                'csr' => $csrPem,
                'private_key' => $privateKeyPem,
            ];

        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'CSR Generation Error: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Onboard device with ZATCA (Compliance CSID)
     */
    public function onboardDevice(string $csr, string $otp): array
    {
        $url = $this->settings->getApiBaseUrl() . '/compliance';

        try {
            $response = Http::withHeaders([
                'Accept' => 'application/json',
                'OTP' => $otp,
                'Accept-Version' => 'V2',
                'Content-Type' => 'application/json',
            ])
            ->timeout(30)
            ->post($url, [
                'csr' => base64_encode($csr),
            ]);

            $responseData = $response->json();

            if ($response->successful()) {
                // Save compliance CSID
                $this->settings->update([
                    'certificate' => base64_decode($responseData['binarySecurityToken'] ?? ''),
                    'compliance_request_id' => $responseData['requestID'] ?? '',
                    'secret_key' => $responseData['secret'] ?? '',
                ]);

                return [
                    'success' => true,
                    'message' => 'Device onboarded successfully',
                    'data' => $responseData,
                ];
            }

            return [
                'success' => false,
                'message' => 'Onboarding failed',
                'errors' => $responseData,
            ];

        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Onboarding Error: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Get Production CSID
     */
    public function getProductionCsid(): array
    {
        $url = $this->settings->getApiBaseUrl() . '/production/csids';

        try {
            $response = Http::withHeaders([
                'Accept' => 'application/json',
                'Accept-Version' => 'V2',
                'Content-Type' => 'application/json',
            ])
            ->withBasicAuth(
                base64_encode($this->settings->certificate),
                $this->settings->secret_key
            )
            ->timeout(30)
            ->post($url, [
                'compliance_request_id' => $this->settings->compliance_request_id,
            ]);

            $responseData = $response->json();

            if ($response->successful()) {
                $this->settings->update([
                    'production_csid' => base64_decode($responseData['binarySecurityToken'] ?? ''),
                    'production_secret' => $responseData['secret'] ?? '',
                    'api_mode' => 'production',
                ]);

                return [
                    'success' => true,
                    'message' => 'Production CSID obtained successfully',
                    'data' => $responseData,
                ];
            }

            return [
                'success' => false,
                'message' => 'Failed to get Production CSID',
                'errors' => $responseData,
            ];

        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Production CSID Error: ' . $e->getMessage(),
            ];
        }
    }
}
