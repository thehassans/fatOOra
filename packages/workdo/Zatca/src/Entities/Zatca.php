<?php

namespace Workdo\Zatca\Entities;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Facades\Auth;
use Salla\ZATCA\GenerateQrCode;
use Salla\ZATCA\Tags\InvoiceDate;
use Salla\ZATCA\Tags\InvoiceTaxAmount;
use Salla\ZATCA\Tags\InvoiceTotalAmount;
use Salla\ZATCA\Tags\TaxNumber;
use Salla\ZATCA\Tags\Seller;

class Zatca extends Model
{
    use HasFactory;

    protected $fillable = [];

    /**
     * Generate ZATCA compliant QR code for an invoice
     * 
     * @param int|null $id Invoice ID
     * @return string|null Base64 encoded QR code image
     */
    public static function QRCODE($id = null)
    {
        if (empty($id)) {
            return null;
        }

        $invoice = \App\Models\Invoice::find($id);

        if (!empty($invoice)) {
            $user = User::find($invoice->user_id);
            $seller = company_setting('company_name', $invoice->created_by, $invoice->workspace) ?? 'Company';
            $TaxNumber = company_setting('vat_number', $invoice->created_by, $invoice->workspace) ?? '';
            $InvoiceDate = company_date_formate($invoice->issue_date, $invoice->created_by, $invoice->workspace);
            $InvoiceTotalAmount = number_format($invoice->getTotal(), 2, '.', '');
            $items = $invoice->items;
        } else {
            $seller = company_setting('company_name', Auth::user()->created_by, getActiveWorkSpace()) ?? 'Company';
            $TaxNumber = company_setting('vat_number', Auth::user()->created_by, getActiveWorkSpace()) ?? '';
            $InvoiceDate = date('Y-m-d H:i:s');
            $InvoiceTotalAmount = '0.00';
            $items = collect();
        }

        $totalTaxPrice = 0;

        if ($items->count() > 0) {
            foreach ($items as $item) {
                if (!empty($item->tax)) {
                    $taxes = \App\Models\Invoice::tax($item->tax);
                    foreach ($taxes as $tax) {
                        if ($tax) {
                            $taxDataPrice = \App\Models\Invoice::taxRate($tax->rate, $item->price, $item->quantity, $item->discount);
                            $totalTaxPrice += $taxDataPrice;
                        }
                    }
                }
            }
        }

        try {
            $displayQRCodeAsBase64 = GenerateQrCode::fromArray([
                new Seller($seller),
                new TaxNumber($TaxNumber),
                new InvoiceDate($InvoiceDate),
                new InvoiceTotalAmount($InvoiceTotalAmount),
                new InvoiceTaxAmount(number_format($totalTaxPrice, 2, '.', ''))
            ])->render();

            return $displayQRCodeAsBase64;
        } catch (\Exception $e) {
            \Log::error('ZATCA QR Code generation failed: ' . $e->getMessage());
            return null;
        }
    }

    protected static function newFactory()
    {
        return \Workdo\Zatca\Database\factories\ZatcaFactory::new();
    }
}
