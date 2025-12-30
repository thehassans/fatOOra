<?php

namespace Workdo\Zatca\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Workdo\Zatca\Entities\ZatcaSettings;
use Workdo\Zatca\Entities\ZatcaInvoice;
use Workdo\Zatca\Services\ZatcaService;

class ZatcaController extends Controller
{
    /**
     * Display ZATCA settings page
     */
    public function settings()
    {
        if (Auth::user()->isAbleTo('zatca manage')) {
            $settings = ZatcaSettings::getSettings();
            return view('zatca::settings.index', compact('settings'));
        }
        return redirect()->back()->with('error', __('Permission denied.'));
    }

    /**
     * Update ZATCA settings
     */
    public function updateSettings(Request $request)
    {
        if (!Auth::user()->isAbleTo('zatca manage')) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        $request->validate([
            'seller_name' => 'required|string|max:255',
            'vat_registration_number' => 'required|string|max:15',
            'building_number' => 'nullable|string|max:10',
            'street_name' => 'nullable|string|max:255',
            'district' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:255',
            'postal_code' => 'nullable|string|max:10',
            'api_mode' => 'required|in:sandbox,simulation,production',
        ]);

        $data = $request->only([
            'seller_name',
            'vat_registration_number',
            'building_number',
            'street_name',
            'district',
            'city',
            'postal_code',
            'country_code',
            'additional_street_address',
            'api_mode',
            'device_serial_number',
            'egs_unit_serial_number',
            'is_enabled',
            'auto_submit',
        ]);

        $data['is_enabled'] = $request->has('is_enabled');
        $data['auto_submit'] = $request->has('auto_submit');

        ZatcaSettings::updateSettings($data);

        return redirect()->back()->with('success', __('ZATCA settings updated successfully.'));
    }

    /**
     * Update ZATCA certificates
     */
    public function updateCertificates(Request $request)
    {
        if (!Auth::user()->isAbleTo('zatca manage')) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        $request->validate([
            'certificate' => 'nullable|string',
            'private_key' => 'nullable|string',
            'secret_key' => 'nullable|string',
            'security_token' => 'nullable|string',
        ]);

        $data = $request->only([
            'certificate',
            'private_key',
            'secret_key',
            'security_token',
        ]);

        // Only update non-empty values
        $data = array_filter($data);

        if (!empty($data)) {
            ZatcaSettings::updateSettings($data);
        }

        return redirect()->back()->with('success', __('ZATCA certificates updated successfully.'));
    }

    /**
     * Generate CSR for ZATCA onboarding
     */
    public function generateCsr(Request $request)
    {
        if (!Auth::user()->isAbleTo('zatca manage')) {
            return response()->json(['success' => false, 'message' => __('Permission denied.')], 403);
        }

        $settings = ZatcaSettings::getSettings();
        if (!$settings) {
            return response()->json(['success' => false, 'message' => __('Please configure ZATCA settings first.')], 400);
        }

        $service = new ZatcaService($settings);
        $result = $service->generateCsr($request->all());

        if ($result['success']) {
            // Save private key to settings
            $settings->update(['private_key' => $result['private_key']]);
        }

        return response()->json($result);
    }

    /**
     * Onboard device with ZATCA
     */
    public function onboard(Request $request)
    {
        if (!Auth::user()->isAbleTo('zatca manage')) {
            return response()->json(['success' => false, 'message' => __('Permission denied.')], 403);
        }

        $request->validate([
            'csr' => 'required|string',
            'otp' => 'required|string|size:6',
        ]);

        $settings = ZatcaSettings::getSettings();
        if (!$settings) {
            return response()->json(['success' => false, 'message' => __('Please configure ZATCA settings first.')], 400);
        }

        $service = new ZatcaService($settings);
        $result = $service->onboardDevice($request->csr, $request->otp);

        return response()->json($result);
    }

    /**
     * Get Production CSID
     */
    public function getProductionCsid()
    {
        if (!Auth::user()->isAbleTo('zatca manage')) {
            return response()->json(['success' => false, 'message' => __('Permission denied.')], 403);
        }

        $settings = ZatcaSettings::getSettings();
        if (!$settings || !$settings->isConfigured()) {
            return response()->json(['success' => false, 'message' => __('Please complete ZATCA onboarding first.')], 400);
        }

        $service = new ZatcaService($settings);
        $result = $service->getProductionCsid();

        return response()->json($result);
    }

    /**
     * Display ZATCA invoices list
     */
    public function invoices(Request $request)
    {
        if (!Auth::user()->isAbleTo('zatca manage')) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        $query = ZatcaInvoice::where('workspace_id', getActiveWorkSpace())
            ->orderBy('created_at', 'desc');

        if ($request->has('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        $zatcaInvoices = $query->paginate(20);

        return view('zatca::invoices.index', compact('zatcaInvoices'));
    }

    /**
     * Show ZATCA invoice details
     */
    public function showInvoice($id)
    {
        if (!Auth::user()->isAbleTo('zatca manage')) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        $zatcaInvoice = ZatcaInvoice::where('workspace_id', getActiveWorkSpace())
            ->findOrFail($id);

        return view('zatca::invoices.show', compact('zatcaInvoice'));
    }

    /**
     * Submit invoice to ZATCA
     */
    public function submitInvoice(Request $request, $invoiceId)
    {
        if (!Auth::user()->isAbleTo('zatca manage')) {
            return response()->json(['success' => false, 'message' => __('Permission denied.')], 403);
        }

        $invoice = Invoice::where('workspace', getActiveWorkSpace())
            ->findOrFail($invoiceId);

        $settings = ZatcaSettings::getSettings();
        if (!$settings || !$settings->isConfigured()) {
            return response()->json([
                'success' => false, 
                'message' => __('ZATCA is not configured. Please configure settings first.')
            ], 400);
        }

        if (!$settings->is_enabled) {
            return response()->json([
                'success' => false, 
                'message' => __('ZATCA integration is disabled.')
            ], 400);
        }

        $service = new ZatcaService($settings);
        $result = $service->processInvoice($invoice);

        return response()->json($result);
    }

    /**
     * Resubmit failed invoice
     */
    public function resubmitInvoice($id)
    {
        if (!Auth::user()->isAbleTo('zatca manage')) {
            return response()->json(['success' => false, 'message' => __('Permission denied.')], 403);
        }

        $zatcaInvoice = ZatcaInvoice::where('workspace_id', getActiveWorkSpace())
            ->findOrFail($id);

        if (!$zatcaInvoice->canResubmit()) {
            return response()->json([
                'success' => false, 
                'message' => __('This invoice cannot be resubmitted.')
            ], 400);
        }

        $invoice = Invoice::find($zatcaInvoice->invoice_id);
        if (!$invoice) {
            return response()->json([
                'success' => false, 
                'message' => __('Original invoice not found.')
            ], 404);
        }

        $settings = ZatcaSettings::getSettings();
        $service = new ZatcaService($settings);
        $result = $service->processInvoice($invoice, $zatcaInvoice->invoice_type);

        return response()->json($result);
    }

    /**
     * Download signed XML
     */
    public function downloadXml($id)
    {
        if (!Auth::user()->isAbleTo('zatca manage')) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        $zatcaInvoice = ZatcaInvoice::where('workspace_id', getActiveWorkSpace())
            ->findOrFail($id);

        if (empty($zatcaInvoice->signed_xml)) {
            return redirect()->back()->with('error', __('No XML available for this invoice.'));
        }

        $filename = 'zatca_invoice_' . $zatcaInvoice->uuid . '.xml';

        return response($zatcaInvoice->signed_xml)
            ->header('Content-Type', 'application/xml')
            ->header('Content-Disposition', 'attachment; filename="' . $filename . '"');
    }

    /**
     * Get QR code for invoice
     */
    public function getQrCode($invoiceId)
    {
        $zatcaInvoice = ZatcaInvoice::where('invoice_id', $invoiceId)
            ->where('invoice_type', 'invoice')
            ->first();

        if ($zatcaInvoice && !empty($zatcaInvoice->qr_code)) {
            return response()->json([
                'success' => true,
                'qr_code' => $zatcaInvoice->qr_code,
            ]);
        }

        // Generate QR code on the fly
        $qrCode = \Workdo\Zatca\Entities\Zatca::QRCODE($invoiceId);

        return response()->json([
            'success' => !empty($qrCode),
            'qr_code' => $qrCode,
        ]);
    }

    /**
     * Test ZATCA connection
     */
    public function testConnection()
    {
        if (!Auth::user()->isAbleTo('zatca manage')) {
            return response()->json(['success' => false, 'message' => __('Permission denied.')], 403);
        }

        $settings = ZatcaSettings::getSettings();
        if (!$settings) {
            return response()->json([
                'success' => false, 
                'message' => __('ZATCA settings not configured.')
            ], 400);
        }

        try {
            $url = $settings->getApiBaseUrl();
            $response = \Illuminate\Support\Facades\Http::timeout(10)->get($url);
            
            return response()->json([
                'success' => true,
                'message' => __('Connection to ZATCA API successful.'),
                'api_mode' => $settings->api_mode,
                'base_url' => $url,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => __('Connection failed: ') . $e->getMessage(),
            ]);
        }
    }

    /**
     * Get ZATCA dashboard statistics
     */
    public function dashboard()
    {
        if (!Auth::user()->isAbleTo('zatca manage')) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        $workspaceId = getActiveWorkSpace();

        $stats = [
            'total' => ZatcaInvoice::where('workspace_id', $workspaceId)->count(),
            'pending' => ZatcaInvoice::where('workspace_id', $workspaceId)->where('status', 'pending')->count(),
            'cleared' => ZatcaInvoice::where('workspace_id', $workspaceId)->where('status', 'cleared')->count(),
            'reported' => ZatcaInvoice::where('workspace_id', $workspaceId)->where('status', 'reported')->count(),
            'rejected' => ZatcaInvoice::where('workspace_id', $workspaceId)->where('status', 'rejected')->count(),
            'errors' => ZatcaInvoice::where('workspace_id', $workspaceId)->where('status', 'error')->count(),
        ];

        $recentInvoices = ZatcaInvoice::where('workspace_id', $workspaceId)
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        $settings = ZatcaSettings::getSettings();

        return view('zatca::dashboard', compact('stats', 'recentInvoices', 'settings'));
    }
}
