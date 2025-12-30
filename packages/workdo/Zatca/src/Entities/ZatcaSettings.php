<?php

namespace Workdo\Zatca\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ZatcaSettings extends Model
{
    use HasFactory;

    protected $table = 'zatca_settings';

    protected $fillable = [
        'workspace_id',
        'created_by',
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
        'certificate',
        'private_key',
        'secret_key',
        'compliance_request_id',
        'security_token',
        'production_csid',
        'production_secret',
        'device_serial_number',
        'egs_unit_serial_number',
        'invoice_counter',
        'previous_invoice_hash',
        'is_enabled',
        'auto_submit',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
        'auto_submit' => 'boolean',
        'invoice_counter' => 'integer',
    ];

    protected $hidden = [
        'private_key',
        'secret_key',
        'security_token',
        'production_secret',
    ];

    /**
     * Get settings for a specific workspace
     */
    public static function getSettings($workspace_id = null, $created_by = null)
    {
        $workspace_id = $workspace_id ?? getActiveWorkSpace();
        $created_by = $created_by ?? creatorId();

        return self::where('workspace_id', $workspace_id)
            ->where('created_by', $created_by)
            ->first();
    }

    /**
     * Create or update settings
     */
    public static function updateSettings($data, $workspace_id = null, $created_by = null)
    {
        $workspace_id = $workspace_id ?? getActiveWorkSpace();
        $created_by = $created_by ?? creatorId();

        return self::updateOrCreate(
            [
                'workspace_id' => $workspace_id,
                'created_by' => $created_by,
            ],
            $data
        );
    }

    /**
     * Increment invoice counter and return the new value
     */
    public function incrementCounter()
    {
        $this->increment('invoice_counter');
        return $this->invoice_counter;
    }

    /**
     * Update the previous invoice hash
     */
    public function updatePreviousHash($hash)
    {
        $this->update(['previous_invoice_hash' => $hash]);
    }

    /**
     * Check if ZATCA is properly configured
     */
    public function isConfigured(): bool
    {
        return !empty($this->seller_name) 
            && !empty($this->vat_registration_number)
            && !empty($this->certificate)
            && !empty($this->private_key);
    }

    /**
     * Get API base URL based on mode
     */
    public function getApiBaseUrl(): string
    {
        return match($this->api_mode) {
            'production' => 'https://gw-fatoora.zatca.gov.sa/e-invoicing/core',
            'simulation' => 'https://gw-fatoora.zatca.gov.sa/e-invoicing/simulation',
            default => 'https://gw-fatoora.zatca.gov.sa/e-invoicing/developer-portal',
        };
    }
}
