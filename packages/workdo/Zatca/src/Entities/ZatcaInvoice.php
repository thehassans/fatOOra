<?php

namespace Workdo\Zatca\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ZatcaInvoice extends Model
{
    use HasFactory;

    protected $table = 'zatca_invoices';

    protected $fillable = [
        'invoice_id',
        'invoice_type',
        'workspace_id',
        'created_by',
        'uuid',
        'invoice_counter',
        'invoice_type_code',
        'invoice_subtype',
        'invoice_hash',
        'previous_invoice_hash',
        'signed_xml',
        'qr_code',
        'status',
        'clearance_status',
        'reporting_status',
        'zatca_response',
        'validation_results',
        'warning_messages',
        'error_messages',
        'submitted_at',
        'cleared_at',
        'retry_count',
    ];

    protected $casts = [
        'invoice_counter' => 'integer',
        'retry_count' => 'integer',
        'submitted_at' => 'datetime',
        'cleared_at' => 'datetime',
    ];

    // Status constants
    const STATUS_PENDING = 'pending';
    const STATUS_SUBMITTED = 'submitted';
    const STATUS_CLEARED = 'cleared';
    const STATUS_REPORTED = 'reported';
    const STATUS_REJECTED = 'rejected';
    const STATUS_ERROR = 'error';

    // Invoice type codes
    const TYPE_TAX_INVOICE = '388';
    const TYPE_CREDIT_NOTE = '381';
    const TYPE_DEBIT_NOTE = '383';

    // Invoice subtypes
    const SUBTYPE_B2B = '0100000';
    const SUBTYPE_B2C = '0200000';

    /**
     * Get the associated invoice
     */
    public function invoice()
    {
        return $this->belongsTo(\App\Models\Invoice::class, 'invoice_id');
    }

    /**
     * Get the associated purchase (if invoice_type is purchase)
     */
    public function purchase()
    {
        return $this->belongsTo(\App\Models\Purchase::class, 'invoice_id');
    }

    /**
     * Find ZATCA invoice by invoice ID and type
     */
    public static function findByInvoice($invoice_id, $type = 'invoice')
    {
        return self::where('invoice_id', $invoice_id)
            ->where('invoice_type', $type)
            ->first();
    }

    /**
     * Check if invoice is successfully submitted
     */
    public function isSubmitted(): bool
    {
        return in_array($this->status, [
            self::STATUS_SUBMITTED,
            self::STATUS_CLEARED,
            self::STATUS_REPORTED
        ]);
    }

    /**
     * Check if invoice can be resubmitted
     */
    public function canResubmit(): bool
    {
        return in_array($this->status, [
            self::STATUS_PENDING,
            self::STATUS_ERROR,
            self::STATUS_REJECTED
        ]) && $this->retry_count < 3;
    }

    /**
     * Mark as submitted
     */
    public function markAsSubmitted($response = null)
    {
        $this->update([
            'status' => self::STATUS_SUBMITTED,
            'submitted_at' => now(),
            'zatca_response' => $response,
        ]);
    }

    /**
     * Mark as cleared
     */
    public function markAsCleared($response = null)
    {
        $this->update([
            'status' => self::STATUS_CLEARED,
            'clearance_status' => 'CLEARED',
            'cleared_at' => now(),
            'zatca_response' => $response,
        ]);
    }

    /**
     * Mark as reported
     */
    public function markAsReported($response = null)
    {
        $this->update([
            'status' => self::STATUS_REPORTED,
            'reporting_status' => 'REPORTED',
            'submitted_at' => now(),
            'zatca_response' => $response,
        ]);
    }

    /**
     * Mark as rejected
     */
    public function markAsRejected($errors, $response = null)
    {
        $this->update([
            'status' => self::STATUS_REJECTED,
            'error_messages' => is_array($errors) ? json_encode($errors) : $errors,
            'zatca_response' => $response,
        ]);
    }

    /**
     * Mark as error
     */
    public function markAsError($errors)
    {
        $this->increment('retry_count');
        $this->update([
            'status' => self::STATUS_ERROR,
            'error_messages' => is_array($errors) ? json_encode($errors) : $errors,
        ]);
    }
}
