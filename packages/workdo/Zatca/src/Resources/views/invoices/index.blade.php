@extends('layouts.main')

@section('page-title')
    {{ __('ZATCA Invoices') }}
@endsection

@section('page-breadcrumb')
    {{ __('ZATCA') }}, {{ __('Invoices') }}
@endsection

@push('css')
<style>
    .status-badge {
        padding: 5px 10px;
        border-radius: 5px;
        font-size: 12px;
        font-weight: 500;
    }
    .status-pending { background-color: #fef3c7; color: #92400e; }
    .status-submitted { background-color: #e0e7ff; color: #3730a3; }
    .status-cleared { background-color: #d1fae5; color: #065f46; }
    .status-reported { background-color: #dbeafe; color: #1e40af; }
    .status-rejected { background-color: #fee2e2; color: #991b1b; }
    .status-error { background-color: #fecaca; color: #dc2626; }
</style>
@endpush

@section('page-action')
<div class="d-flex gap-2">
    <a href="{{ route('zatca.dashboard') }}" class="btn btn-sm btn-secondary">
        <i class="ti ti-arrow-left me-1"></i>{{ __('Back to Dashboard') }}
    </a>
</div>
@endsection

@section('content')
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="ti ti-file-invoice me-2"></i>{{ __('ZATCA Invoices') }}</h5>
                    <form method="GET" class="d-flex gap-2">
                        <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="all">{{ __('All Status') }}</option>
                            <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>{{ __('Pending') }}</option>
                            <option value="submitted" {{ request('status') == 'submitted' ? 'selected' : '' }}>{{ __('Submitted') }}</option>
                            <option value="cleared" {{ request('status') == 'cleared' ? 'selected' : '' }}>{{ __('Cleared') }}</option>
                            <option value="reported" {{ request('status') == 'reported' ? 'selected' : '' }}>{{ __('Reported') }}</option>
                            <option value="rejected" {{ request('status') == 'rejected' ? 'selected' : '' }}>{{ __('Rejected') }}</option>
                            <option value="error" {{ request('status') == 'error' ? 'selected' : '' }}>{{ __('Error') }}</option>
                        </select>
                    </form>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>{{ __('Invoice #') }}</th>
                                <th>{{ __('UUID') }}</th>
                                <th>{{ __('Counter') }}</th>
                                <th>{{ __('Type') }}</th>
                                <th>{{ __('Status') }}</th>
                                <th>{{ __('Submitted') }}</th>
                                <th>{{ __('Created') }}</th>
                                <th class="text-end">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($zatcaInvoices as $zatcaInvoice)
                                <tr>
                                    <td>
                                        <a href="{{ route('zatca.invoices.show', $zatcaInvoice->id) }}" class="fw-bold">
                                            #{{ $zatcaInvoice->invoice_id }}
                                        </a>
                                    </td>
                                    <td>
                                        <small class="text-muted font-monospace">{{ Str::limit($zatcaInvoice->uuid, 20) }}</small>
                                        <button class="btn btn-sm btn-link p-0 ms-1" onclick="copyToClipboard('{{ $zatcaInvoice->uuid }}')" title="{{ __('Copy UUID') }}">
                                            <i class="ti ti-copy"></i>
                                        </button>
                                    </td>
                                    <td>
                                        <span class="badge bg-secondary">{{ $zatcaInvoice->invoice_counter }}</span>
                                    </td>
                                    <td>
                                        @if($zatcaInvoice->invoice_subtype == '0100000')
                                            <span class="badge bg-primary">B2B</span>
                                        @else
                                            <span class="badge bg-info">B2C</span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="status-badge status-{{ $zatcaInvoice->status }}">
                                            {{ ucfirst($zatcaInvoice->status) }}
                                        </span>
                                    </td>
                                    <td>
                                        @if($zatcaInvoice->submitted_at)
                                            <small>{{ $zatcaInvoice->submitted_at->format('Y-m-d H:i') }}</small>
                                        @else
                                            <small class="text-muted">-</small>
                                        @endif
                                    </td>
                                    <td>
                                        <small>{{ $zatcaInvoice->created_at->format('Y-m-d H:i') }}</small>
                                    </td>
                                    <td class="text-end">
                                        <div class="btn-group">
                                            <a href="{{ route('zatca.invoices.show', $zatcaInvoice->id) }}" 
                                               class="btn btn-sm btn-outline-primary" title="{{ __('View') }}">
                                                <i class="ti ti-eye"></i>
                                            </a>
                                            @if($zatcaInvoice->signed_xml)
                                                <a href="{{ route('zatca.invoices.xml', $zatcaInvoice->id) }}" 
                                                   class="btn btn-sm btn-outline-secondary" title="{{ __('Download XML') }}">
                                                    <i class="ti ti-download"></i>
                                                </a>
                                            @endif
                                            @if($zatcaInvoice->canResubmit())
                                                <button type="button" class="btn btn-sm btn-outline-warning resubmit-btn" 
                                                        data-id="{{ $zatcaInvoice->id }}" title="{{ __('Resubmit') }}">
                                                    <i class="ti ti-refresh"></i>
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center py-5">
                                        <i class="ti ti-file-off text-muted" style="font-size: 48px;"></i>
                                        <p class="mt-3 mb-0 text-muted">{{ __('No ZATCA invoices found') }}</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @if($zatcaInvoices->hasPages())
                <div class="card-footer">
                    {{ $zatcaInvoices->withQueryString()->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(function() {
        toastrs('Success', '{{ __("UUID copied to clipboard") }}', 'success');
    });
}

$(document).ready(function() {
    $('.resubmit-btn').click(function() {
        var btn = $(this);
        var id = btn.data('id');
        
        if (!confirm('{{ __("Are you sure you want to resubmit this invoice?") }}')) {
            return;
        }
        
        btn.prop('disabled', true).html('<i class="ti ti-loader"></i>');
        
        $.ajax({
            url: '{{ url("zatca/invoices") }}/' + id + '/resubmit',
            type: 'POST',
            data: { _token: '{{ csrf_token() }}' },
            success: function(response) {
                if (response.success) {
                    toastrs('Success', response.message, 'success');
                    setTimeout(function() { location.reload(); }, 2000);
                } else {
                    toastrs('Error', response.message, 'error');
                    btn.prop('disabled', false).html('<i class="ti ti-refresh"></i>');
                }
            },
            error: function(xhr) {
                toastrs('Error', xhr.responseJSON?.message || 'Resubmission failed', 'error');
                btn.prop('disabled', false).html('<i class="ti ti-refresh"></i>');
            }
        });
    });
});
</script>
@endpush
