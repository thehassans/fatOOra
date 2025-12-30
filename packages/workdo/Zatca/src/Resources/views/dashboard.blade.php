@extends('layouts.main')

@section('page-title')
    {{ __('ZATCA Dashboard') }}
@endsection

@section('page-breadcrumb')
    {{ __('ZATCA') }}
@endsection

@push('css')
<style>
    .zatca-stat-card {
        border-radius: 10px;
        transition: transform 0.2s;
    }
    .zatca-stat-card:hover {
        transform: translateY(-2px);
    }
    .status-badge {
        padding: 5px 10px;
        border-radius: 5px;
        font-size: 12px;
        font-weight: 500;
    }
    .status-pending { background-color: #fef3c7; color: #92400e; }
    .status-cleared { background-color: #d1fae5; color: #065f46; }
    .status-reported { background-color: #dbeafe; color: #1e40af; }
    .status-rejected { background-color: #fee2e2; color: #991b1b; }
    .status-error { background-color: #fecaca; color: #dc2626; }
</style>
@endpush

@section('page-action')
<div class="d-flex gap-2">
    <a href="{{ route('zatca.settings') }}" class="btn btn-sm btn-primary">
        <i class="ti ti-settings me-1"></i>{{ __('Settings') }}
    </a>
    <a href="{{ route('zatca.invoices') }}" class="btn btn-sm btn-secondary">
        <i class="ti ti-file-invoice me-1"></i>{{ __('All Invoices') }}
    </a>
</div>
@endsection

@section('content')
<div class="row">
    <!-- Statistics Cards -->
    <div class="col-lg-2 col-md-4 col-sm-6 mb-4">
        <div class="card zatca-stat-card bg-primary text-white">
            <div class="card-body text-center">
                <h3 class="mb-1">{{ $stats['total'] }}</h3>
                <p class="mb-0">{{ __('Total') }}</p>
            </div>
        </div>
    </div>
    <div class="col-lg-2 col-md-4 col-sm-6 mb-4">
        <div class="card zatca-stat-card bg-warning text-dark">
            <div class="card-body text-center">
                <h3 class="mb-1">{{ $stats['pending'] }}</h3>
                <p class="mb-0">{{ __('Pending') }}</p>
            </div>
        </div>
    </div>
    <div class="col-lg-2 col-md-4 col-sm-6 mb-4">
        <div class="card zatca-stat-card bg-success text-white">
            <div class="card-body text-center">
                <h3 class="mb-1">{{ $stats['cleared'] }}</h3>
                <p class="mb-0">{{ __('Cleared') }}</p>
            </div>
        </div>
    </div>
    <div class="col-lg-2 col-md-4 col-sm-6 mb-4">
        <div class="card zatca-stat-card bg-info text-white">
            <div class="card-body text-center">
                <h3 class="mb-1">{{ $stats['reported'] }}</h3>
                <p class="mb-0">{{ __('Reported') }}</p>
            </div>
        </div>
    </div>
    <div class="col-lg-2 col-md-4 col-sm-6 mb-4">
        <div class="card zatca-stat-card bg-danger text-white">
            <div class="card-body text-center">
                <h3 class="mb-1">{{ $stats['rejected'] }}</h3>
                <p class="mb-0">{{ __('Rejected') }}</p>
            </div>
        </div>
    </div>
    <div class="col-lg-2 col-md-4 col-sm-6 mb-4">
        <div class="card zatca-stat-card bg-dark text-white">
            <div class="card-body text-center">
                <h3 class="mb-1">{{ $stats['errors'] }}</h3>
                <p class="mb-0">{{ __('Errors') }}</p>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Configuration Status -->
    <div class="col-lg-4 mb-4">
        <div class="card h-100">
            <div class="card-header">
                <h5 class="mb-0"><i class="ti ti-settings me-2"></i>{{ __('Configuration Status') }}</h5>
            </div>
            <div class="card-body">
                @if($settings)
                    <ul class="list-unstyled mb-0">
                        <li class="d-flex justify-content-between align-items-center mb-3">
                            <span>{{ __('ZATCA Enabled') }}</span>
                            @if($settings->is_enabled)
                                <span class="badge bg-success">{{ __('Yes') }}</span>
                            @else
                                <span class="badge bg-danger">{{ __('No') }}</span>
                            @endif
                        </li>
                        <li class="d-flex justify-content-between align-items-center mb-3">
                            <span>{{ __('Auto Submit') }}</span>
                            @if($settings->auto_submit)
                                <span class="badge bg-success">{{ __('Yes') }}</span>
                            @else
                                <span class="badge bg-secondary">{{ __('No') }}</span>
                            @endif
                        </li>
                        <li class="d-flex justify-content-between align-items-center mb-3">
                            <span>{{ __('API Mode') }}</span>
                            <span class="badge bg-info">{{ ucfirst($settings->api_mode) }}</span>
                        </li>
                        <li class="d-flex justify-content-between align-items-center mb-3">
                            <span>{{ __('VAT Number') }}</span>
                            <span>{{ $settings->vat_registration_number ?? '-' }}</span>
                        </li>
                        <li class="d-flex justify-content-between align-items-center mb-3">
                            <span>{{ __('Certificate') }}</span>
                            @if($settings->certificate)
                                <span class="badge bg-success">{{ __('Configured') }}</span>
                            @else
                                <span class="badge bg-warning">{{ __('Not Set') }}</span>
                            @endif
                        </li>
                        <li class="d-flex justify-content-between align-items-center">
                            <span>{{ __('Invoice Counter') }}</span>
                            <span class="badge bg-primary">{{ $settings->invoice_counter }}</span>
                        </li>
                    </ul>
                @else
                    <div class="text-center py-4">
                        <i class="ti ti-alert-circle text-warning" style="font-size: 48px;"></i>
                        <p class="mt-3 mb-0">{{ __('ZATCA not configured') }}</p>
                        <a href="{{ route('zatca.settings') }}" class="btn btn-primary btn-sm mt-3">
                            {{ __('Configure Now') }}
                        </a>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Recent Invoices -->
    <div class="col-lg-8 mb-4">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="ti ti-file-invoice me-2"></i>{{ __('Recent ZATCA Invoices') }}</h5>
                <a href="{{ route('zatca.invoices') }}" class="btn btn-sm btn-outline-primary">{{ __('View All') }}</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>{{ __('Invoice') }}</th>
                                <th>{{ __('UUID') }}</th>
                                <th>{{ __('Type') }}</th>
                                <th>{{ __('Status') }}</th>
                                <th>{{ __('Date') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentInvoices as $zatcaInvoice)
                                <tr>
                                    <td>
                                        <a href="{{ route('zatca.invoices.show', $zatcaInvoice->id) }}">
                                            #{{ $zatcaInvoice->invoice_id }}
                                        </a>
                                    </td>
                                    <td>
                                        <small class="text-muted">{{ Str::limit($zatcaInvoice->uuid, 15) }}</small>
                                    </td>
                                    <td>
                                        @if($zatcaInvoice->invoice_subtype == '0100000')
                                            <span class="badge bg-primary">B2B</span>
                                        @else
                                            <span class="badge bg-secondary">B2C</span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="status-badge status-{{ $zatcaInvoice->status }}">
                                            {{ ucfirst($zatcaInvoice->status) }}
                                        </span>
                                    </td>
                                    <td>
                                        <small>{{ $zatcaInvoice->created_at->format('Y-m-d H:i') }}</small>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center py-4">
                                        {{ __('No ZATCA invoices found') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
