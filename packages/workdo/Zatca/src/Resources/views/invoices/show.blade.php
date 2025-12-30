@extends('layouts.main')

@section('page-title')
    {{ __('ZATCA Invoice Details') }}
@endsection

@section('page-breadcrumb')
    {{ __('ZATCA') }}, {{ __('Invoices') }}, {{ __('Details') }}
@endsection

@push('css')
<style>
    .status-badge {
        padding: 8px 15px;
        border-radius: 5px;
        font-size: 14px;
        font-weight: 500;
    }
    .status-pending { background-color: #fef3c7; color: #92400e; }
    .status-submitted { background-color: #e0e7ff; color: #3730a3; }
    .status-cleared { background-color: #d1fae5; color: #065f46; }
    .status-reported { background-color: #dbeafe; color: #1e40af; }
    .status-rejected { background-color: #fee2e2; color: #991b1b; }
    .status-error { background-color: #fecaca; color: #dc2626; }
    .info-label {
        font-weight: 600;
        color: #6b7280;
        font-size: 13px;
        text-transform: uppercase;
    }
    .qr-code-container {
        background: #f9fafb;
        border-radius: 10px;
        padding: 20px;
        text-align: center;
    }
</style>
@endpush

@section('page-action')
<div class="d-flex gap-2">
    <a href="{{ route('zatca.invoices') }}" class="btn btn-sm btn-secondary">
        <i class="ti ti-arrow-left me-1"></i>{{ __('Back to List') }}
    </a>
    @if($zatcaInvoice->signed_xml)
        <a href="{{ route('zatca.invoices.xml', $zatcaInvoice->id) }}" class="btn btn-sm btn-primary">
            <i class="ti ti-download me-1"></i>{{ __('Download XML') }}
        </a>
    @endif
    @if($zatcaInvoice->canResubmit())
        <button type="button" class="btn btn-sm btn-warning" id="resubmitBtn">
            <i class="ti ti-refresh me-1"></i>{{ __('Resubmit') }}
        </button>
    @endif
</div>
@endsection

@section('content')
<div class="row">
    <!-- Main Info -->
    <div class="col-lg-8">
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="ti ti-file-invoice me-2"></i>{{ __('Invoice Information') }}</h5>
                <span class="status-badge status-{{ $zatcaInvoice->status }}">
                    {{ ucfirst($zatcaInvoice->status) }}
                </span>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6 mb-4">
                        <div class="info-label">{{ __('Invoice ID') }}</div>
                        <div class="fs-5">#{{ $zatcaInvoice->invoice_id }}</div>
                    </div>
                    <div class="col-md-6 mb-4">
                        <div class="info-label">{{ __('Invoice Type') }}</div>
                        <div>
                            @if($zatcaInvoice->invoice_subtype == '0100000')
                                <span class="badge bg-primary fs-6">B2B (Business to Business)</span>
                            @else
                                <span class="badge bg-info fs-6">B2C (Business to Consumer)</span>
                            @endif
                        </div>
                    </div>
                    <div class="col-md-12 mb-4">
                        <div class="info-label">{{ __('UUID') }}</div>
                        <div class="d-flex align-items-center gap-2">
                            <code class="fs-6">{{ $zatcaInvoice->uuid }}</code>
                            <button class="btn btn-sm btn-outline-secondary" onclick="copyToClipboard('{{ $zatcaInvoice->uuid }}')">
                                <i class="ti ti-copy"></i>
                            </button>
                        </div>
                    </div>
                    <div class="col-md-4 mb-4">
                        <div class="info-label">{{ __('Invoice Counter (ICV)') }}</div>
                        <div class="fs-5">{{ $zatcaInvoice->invoice_counter }}</div>
                    </div>
                    <div class="col-md-4 mb-4">
                        <div class="info-label">{{ __('Type Code') }}</div>
                        <div class="fs-5">{{ $zatcaInvoice->invoice_type_code }}</div>
                    </div>
                    <div class="col-md-4 mb-4">
                        <div class="info-label">{{ __('Retry Count') }}</div>
                        <div class="fs-5">{{ $zatcaInvoice->retry_count }}</div>
                    </div>
                </div>

                <hr>

                <div class="row">
                    <div class="col-md-6 mb-4">
                        <div class="info-label">{{ __('Created At') }}</div>
                        <div>{{ $zatcaInvoice->created_at->format('Y-m-d H:i:s') }}</div>
                    </div>
                    <div class="col-md-6 mb-4">
                        <div class="info-label">{{ __('Submitted At') }}</div>
                        <div>{{ $zatcaInvoice->submitted_at ? $zatcaInvoice->submitted_at->format('Y-m-d H:i:s') : '-' }}</div>
                    </div>
                    @if($zatcaInvoice->cleared_at)
                        <div class="col-md-6 mb-4">
                            <div class="info-label">{{ __('Cleared At') }}</div>
                            <div>{{ $zatcaInvoice->cleared_at->format('Y-m-d H:i:s') }}</div>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Hash Information -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="ti ti-hash me-2"></i>{{ __('Hash Information') }}</h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <div class="info-label">{{ __('Invoice Hash') }}</div>
                    <code class="d-block p-2 bg-light rounded text-break">{{ $zatcaInvoice->invoice_hash ?? '-' }}</code>
                </div>
                <div class="mb-3">
                    <div class="info-label">{{ __('Previous Invoice Hash') }}</div>
                    <code class="d-block p-2 bg-light rounded text-break">{{ $zatcaInvoice->previous_invoice_hash ?? '-' }}</code>
                </div>
            </div>
        </div>

        <!-- Error/Warning Messages -->
        @if($zatcaInvoice->error_messages || $zatcaInvoice->warning_messages)
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="ti ti-alert-triangle me-2"></i>{{ __('Messages') }}</h5>
                </div>
                <div class="card-body">
                    @if($zatcaInvoice->error_messages)
                        <div class="alert alert-danger">
                            <strong>{{ __('Errors:') }}</strong>
                            <pre class="mb-0 mt-2">{{ is_string($zatcaInvoice->error_messages) ? $zatcaInvoice->error_messages : json_encode(json_decode($zatcaInvoice->error_messages), JSON_PRETTY_PRINT) }}</pre>
                        </div>
                    @endif
                    @if($zatcaInvoice->warning_messages)
                        <div class="alert alert-warning">
                            <strong>{{ __('Warnings:') }}</strong>
                            <pre class="mb-0 mt-2">{{ is_string($zatcaInvoice->warning_messages) ? $zatcaInvoice->warning_messages : json_encode(json_decode($zatcaInvoice->warning_messages), JSON_PRETTY_PRINT) }}</pre>
                        </div>
                    @endif
                </div>
            </div>
        @endif

        <!-- ZATCA Response -->
        @if($zatcaInvoice->zatca_response)
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="ti ti-server me-2"></i>{{ __('ZATCA Response') }}</h5>
                </div>
                <div class="card-body">
                    <pre class="bg-dark text-light p-3 rounded" style="max-height: 400px; overflow: auto;">{{ json_encode(json_decode($zatcaInvoice->zatca_response), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                </div>
            </div>
        @endif
    </div>

    <!-- Sidebar -->
    <div class="col-lg-4">
        <!-- QR Code -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="ti ti-qrcode me-2"></i>{{ __('QR Code') }}</h5>
            </div>
            <div class="card-body">
                <div class="qr-code-container">
                    @if($zatcaInvoice->qr_code)
                        <img src="{{ $zatcaInvoice->qr_code }}" alt="ZATCA QR Code" class="img-fluid" style="max-width: 200px;">
                    @else
                        <div class="text-muted py-4">
                            <i class="ti ti-qrcode-off" style="font-size: 48px;"></i>
                            <p class="mt-2 mb-0">{{ __('QR Code not generated') }}</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Status Timeline -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="ti ti-timeline me-2"></i>{{ __('Status') }}</h5>
            </div>
            <div class="card-body">
                <ul class="list-unstyled mb-0">
                    <li class="d-flex align-items-center mb-3">
                        <span class="badge {{ $zatcaInvoice->status ? 'bg-success' : 'bg-secondary' }} me-3">
                            <i class="ti ti-check"></i>
                        </span>
                        <span>{{ __('Created') }}</span>
                    </li>
                    <li class="d-flex align-items-center mb-3">
                        <span class="badge {{ $zatcaInvoice->submitted_at ? 'bg-success' : 'bg-secondary' }} me-3">
                            <i class="ti ti-{{ $zatcaInvoice->submitted_at ? 'check' : 'clock' }}"></i>
                        </span>
                        <span>{{ __('Submitted') }}</span>
                    </li>
                    <li class="d-flex align-items-center mb-3">
                        <span class="badge {{ in_array($zatcaInvoice->status, ['cleared', 'reported']) ? 'bg-success' : 'bg-secondary' }} me-3">
                            <i class="ti ti-{{ in_array($zatcaInvoice->status, ['cleared', 'reported']) ? 'check' : 'clock' }}"></i>
                        </span>
                        <span>{{ $zatcaInvoice->invoice_subtype == '0100000' ? __('Cleared') : __('Reported') }}</span>
                    </li>
                </ul>

                @if($zatcaInvoice->clearance_status)
                    <div class="mt-3 p-2 bg-light rounded">
                        <small class="text-muted">{{ __('Clearance Status:') }}</small>
                        <div class="fw-bold">{{ $zatcaInvoice->clearance_status }}</div>
                    </div>
                @endif

                @if($zatcaInvoice->reporting_status)
                    <div class="mt-3 p-2 bg-light rounded">
                        <small class="text-muted">{{ __('Reporting Status:') }}</small>
                        <div class="fw-bold">{{ $zatcaInvoice->reporting_status }}</div>
                    </div>
                @endif
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="ti ti-bolt me-2"></i>{{ __('Quick Actions') }}</h5>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    @if($zatcaInvoice->invoice_type == 'invoice' && $zatcaInvoice->invoice)
                        <a href="{{ route('invoice.show', \Crypt::encrypt($zatcaInvoice->invoice_id)) }}" class="btn btn-outline-primary" target="_blank">
                            <i class="ti ti-eye me-1"></i>{{ __('View Original Invoice') }}
                        </a>
                    @endif
                    @if($zatcaInvoice->signed_xml)
                        <a href="{{ route('zatca.invoices.xml', $zatcaInvoice->id) }}" class="btn btn-outline-secondary">
                            <i class="ti ti-download me-1"></i>{{ __('Download Signed XML') }}
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(function() {
        toastrs('Success', '{{ __("Copied to clipboard") }}', 'success');
    });
}

$(document).ready(function() {
    $('#resubmitBtn').click(function() {
        if (!confirm('{{ __("Are you sure you want to resubmit this invoice?") }}')) {
            return;
        }
        
        var btn = $(this);
        btn.prop('disabled', true).html('<i class="ti ti-loader me-1"></i>{{ __("Resubmitting...") }}');
        
        $.ajax({
            url: '{{ route("zatca.invoices.resubmit", $zatcaInvoice->id) }}',
            type: 'POST',
            data: { _token: '{{ csrf_token() }}' },
            success: function(response) {
                if (response.success) {
                    toastrs('Success', response.message, 'success');
                    setTimeout(function() { location.reload(); }, 2000);
                } else {
                    toastrs('Error', response.message, 'error');
                    btn.prop('disabled', false).html('<i class="ti ti-refresh me-1"></i>{{ __("Resubmit") }}');
                }
            },
            error: function(xhr) {
                toastrs('Error', xhr.responseJSON?.message || 'Resubmission failed', 'error');
                btn.prop('disabled', false).html('<i class="ti ti-refresh me-1"></i>{{ __("Resubmit") }}');
            }
        });
    });
});
</script>
@endpush
