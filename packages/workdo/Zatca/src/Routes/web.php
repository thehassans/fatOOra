<?php

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

use Illuminate\Support\Facades\Route;
use Workdo\Zatca\Http\Controllers\ZatcaController;

Route::group(['middleware' => ['web', 'auth', 'verified', 'PlanModuleCheck:Zatca']], function () {
    Route::prefix('zatca')->name('zatca.')->group(function () {
        // Dashboard
        Route::get('/', [ZatcaController::class, 'dashboard'])->name('dashboard');
        
        // Settings
        Route::get('/settings', [ZatcaController::class, 'settings'])->name('settings');
        Route::post('/settings', [ZatcaController::class, 'updateSettings'])->name('settings.update');
        Route::post('/settings/certificates', [ZatcaController::class, 'updateCertificates'])->name('settings.certificates');
        
        // Onboarding
        Route::post('/generate-csr', [ZatcaController::class, 'generateCsr'])->name('generate-csr');
        Route::post('/onboard', [ZatcaController::class, 'onboard'])->name('onboard');
        Route::post('/production-csid', [ZatcaController::class, 'getProductionCsid'])->name('production-csid');
        
        // Connection Test
        Route::post('/test-connection', [ZatcaController::class, 'testConnection'])->name('test-connection');
        
        // Invoices
        Route::get('/invoices', [ZatcaController::class, 'invoices'])->name('invoices');
        Route::get('/invoices/{id}', [ZatcaController::class, 'showInvoice'])->name('invoices.show');
        Route::post('/invoices/{invoiceId}/submit', [ZatcaController::class, 'submitInvoice'])->name('invoices.submit');
        Route::post('/invoices/{id}/resubmit', [ZatcaController::class, 'resubmitInvoice'])->name('invoices.resubmit');
        Route::get('/invoices/{id}/xml', [ZatcaController::class, 'downloadXml'])->name('invoices.xml');
        Route::get('/invoices/{invoiceId}/qr-code', [ZatcaController::class, 'getQrCode'])->name('invoices.qr-code');
    });
});