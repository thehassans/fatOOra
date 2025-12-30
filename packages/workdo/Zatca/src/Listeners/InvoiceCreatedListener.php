<?php

namespace Workdo\Zatca\Listeners;

use App\Models\Invoice;
use Illuminate\Support\Facades\Log;
use Workdo\Zatca\Entities\ZatcaSettings;
use Workdo\Zatca\Services\ZatcaService;

class InvoiceCreatedListener
{
    /**
     * Handle the event.
     */
    public function handle($event): void
    {
        try {
            // Check if this is an invoice creation event
            $invoice = null;
            
            if (isset($event->invoice)) {
                $invoice = $event->invoice;
            } elseif (isset($event->request) && isset($event->request['invoice_id'])) {
                $invoice = Invoice::find($event->request['invoice_id']);
            }

            if (!$invoice) {
                return;
            }

            // Get ZATCA settings
            $settings = ZatcaSettings::getSettings($invoice->workspace, $invoice->created_by);

            if (!$settings || !$settings->is_enabled || !$settings->auto_submit) {
                return;
            }

            if (!$settings->isConfigured()) {
                Log::warning('ZATCA auto-submit skipped: Settings not fully configured', [
                    'invoice_id' => $invoice->id,
                ]);
                return;
            }

            // Process and submit invoice to ZATCA
            $service = new ZatcaService($settings);
            $result = $service->processInvoice($invoice);

            if ($result['success']) {
                Log::info('ZATCA invoice auto-submitted successfully', [
                    'invoice_id' => $invoice->id,
                    'zatca_uuid' => $result['zatca_invoice']->uuid ?? null,
                ]);
            } else {
                Log::error('ZATCA invoice auto-submit failed', [
                    'invoice_id' => $invoice->id,
                    'message' => $result['message'] ?? 'Unknown error',
                ]);
            }

        } catch (\Exception $e) {
            Log::error('ZATCA Listener Error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);
        }
    }
}
