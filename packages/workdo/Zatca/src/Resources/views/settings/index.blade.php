@extends('layouts.main')

@section('page-title')
    {{ __('ZATCA Settings') }}
@endsection

@section('page-breadcrumb')
    {{ __('ZATCA') }}, {{ __('Settings') }}
@endsection

@section('page-action')
<div class="d-flex gap-2">
    <a href="{{ route('zatca.dashboard') }}" class="btn btn-sm btn-secondary">
        <i class="ti ti-arrow-left me-1"></i>{{ __('Back to Dashboard') }}
    </a>
    <button type="button" class="btn btn-sm btn-info" id="testConnection">
        <i class="ti ti-plug me-1"></i>{{ __('Test Connection') }}
    </button>
</div>
@endsection

@section('content')
<div class="row">
    <!-- Business Information -->
    <div class="col-lg-6 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="ti ti-building me-2"></i>{{ __('Business Information') }}</h5>
            </div>
            <div class="card-body">
                <form action="{{ route('zatca.settings.update') }}" method="POST">
                    @csrf
                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <label class="form-label">{{ __('Seller Name') }} <span class="text-danger">*</span></label>
                            <input type="text" name="seller_name" class="form-control" 
                                value="{{ $settings->seller_name ?? '' }}" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">{{ __('VAT Registration Number') }} <span class="text-danger">*</span></label>
                            <input type="text" name="vat_registration_number" class="form-control" 
                                value="{{ $settings->vat_registration_number ?? '' }}" 
                                placeholder="3XXXXXXXXXX00003" maxlength="15" required>
                            <small class="text-muted">{{ __('15 digit VAT number') }}</small>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">{{ __('Building Number') }}</label>
                            <input type="text" name="building_number" class="form-control" 
                                value="{{ $settings->building_number ?? '' }}" maxlength="10">
                        </div>
                        <div class="col-md-12 mb-3">
                            <label class="form-label">{{ __('Street Name') }}</label>
                            <input type="text" name="street_name" class="form-control" 
                                value="{{ $settings->street_name ?? '' }}">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">{{ __('District') }}</label>
                            <input type="text" name="district" class="form-control" 
                                value="{{ $settings->district ?? '' }}">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">{{ __('City') }}</label>
                            <input type="text" name="city" class="form-control" 
                                value="{{ $settings->city ?? '' }}">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">{{ __('Postal Code') }}</label>
                            <input type="text" name="postal_code" class="form-control" 
                                value="{{ $settings->postal_code ?? '' }}" maxlength="10">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">{{ __('Country Code') }}</label>
                            <input type="text" name="country_code" class="form-control" 
                                value="{{ $settings->country_code ?? 'SA' }}" maxlength="2" readonly>
                        </div>
                        <div class="col-md-12 mb-3">
                            <label class="form-label">{{ __('Additional Street Address') }}</label>
                            <input type="text" name="additional_street_address" class="form-control" 
                                value="{{ $settings->additional_street_address ?? '' }}">
                        </div>
                    </div>

                    <hr>
                    <h6 class="mb-3"><i class="ti ti-settings me-2"></i>{{ __('Integration Settings') }}</h6>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">{{ __('API Mode') }} <span class="text-danger">*</span></label>
                            <select name="api_mode" class="form-select" required>
                                <option value="sandbox" {{ ($settings->api_mode ?? '') == 'sandbox' ? 'selected' : '' }}>
                                    {{ __('Sandbox (Development)') }}
                                </option>
                                <option value="simulation" {{ ($settings->api_mode ?? '') == 'simulation' ? 'selected' : '' }}>
                                    {{ __('Simulation') }}
                                </option>
                                <option value="production" {{ ($settings->api_mode ?? '') == 'production' ? 'selected' : '' }}>
                                    {{ __('Production') }}
                                </option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">{{ __('Device Serial Number') }}</label>
                            <input type="text" name="device_serial_number" class="form-control" 
                                value="{{ $settings->device_serial_number ?? '' }}">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">{{ __('EGS Unit Serial Number') }}</label>
                            <input type="text" name="egs_unit_serial_number" class="form-control" 
                                value="{{ $settings->egs_unit_serial_number ?? '' }}">
                        </div>
                        <div class="col-md-6 mb-3">
                            <div class="form-check form-switch mt-4">
                                <input type="checkbox" name="is_enabled" class="form-check-input" id="is_enabled"
                                    {{ ($settings->is_enabled ?? false) ? 'checked' : '' }}>
                                <label class="form-check-label" for="is_enabled">{{ __('Enable ZATCA Integration') }}</label>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <div class="form-check form-switch">
                                <input type="checkbox" name="auto_submit" class="form-check-input" id="auto_submit"
                                    {{ ($settings->auto_submit ?? false) ? 'checked' : '' }}>
                                <label class="form-check-label" for="auto_submit">{{ __('Auto-submit invoices to ZATCA') }}</label>
                            </div>
                        </div>
                    </div>

                    <div class="text-end">
                        <button type="submit" class="btn btn-primary">
                            <i class="ti ti-device-floppy me-1"></i>{{ __('Save Settings') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Certificates & Onboarding -->
    <div class="col-lg-6 mb-4">
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="ti ti-certificate me-2"></i>{{ __('Certificates & Credentials') }}</h5>
            </div>
            <div class="card-body">
                <form action="{{ route('zatca.settings.certificates') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">{{ __('Certificate (PEM)') }}</label>
                        <textarea name="certificate" class="form-control" rows="4" 
                            placeholder="-----BEGIN CERTIFICATE-----">{{ $settings->certificate ?? '' }}</textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">{{ __('Private Key (PEM)') }}</label>
                        <textarea name="private_key" class="form-control" rows="4" 
                            placeholder="-----BEGIN PRIVATE KEY-----"></textarea>
                        <small class="text-muted">{{ __('Leave empty to keep existing key') }}</small>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">{{ __('Security Token') }}</label>
                            <input type="password" name="security_token" class="form-control" 
                                placeholder="Enter security token">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">{{ __('Secret Key') }}</label>
                            <input type="password" name="secret_key" class="form-control" 
                                placeholder="Enter secret key">
                        </div>
                    </div>
                    <div class="text-end">
                        <button type="submit" class="btn btn-primary">
                            <i class="ti ti-device-floppy me-1"></i>{{ __('Save Certificates') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ZATCA Onboarding -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="ti ti-rocket me-2"></i>{{ __('ZATCA Onboarding') }}</h5>
            </div>
            <div class="card-body">
                <div class="alert alert-info">
                    <i class="ti ti-info-circle me-2"></i>
                    {{ __('Follow these steps to onboard with ZATCA:') }}
                    <ol class="mb-0 mt-2">
                        <li>{{ __('Generate CSR (Certificate Signing Request)') }}</li>
                        <li>{{ __('Get OTP from ZATCA portal') }}</li>
                        <li>{{ __('Submit CSR with OTP to get Compliance CSID') }}</li>
                        <li>{{ __('Get Production CSID for live environment') }}</li>
                    </ol>
                </div>

                <div class="mb-3">
                    <label class="form-label">{{ __('Generated CSR') }}</label>
                    <textarea id="csrOutput" class="form-control" rows="3" readonly 
                        placeholder="{{ __('CSR will appear here after generation') }}"></textarea>
                </div>

                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">{{ __('OTP from ZATCA') }}</label>
                        <input type="text" id="zatcaOtp" class="form-control" maxlength="6" 
                            placeholder="123456">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">{{ __('Compliance Request ID') }}</label>
                        <input type="text" class="form-control" readonly 
                            value="{{ $settings->compliance_request_id ?? '' }}">
                    </div>
                </div>

                <div class="d-flex gap-2 flex-wrap">
                    <button type="button" class="btn btn-outline-primary" id="generateCsr">
                        <i class="ti ti-key me-1"></i>{{ __('Generate CSR') }}
                    </button>
                    <button type="button" class="btn btn-outline-success" id="submitOnboarding" 
                        {{ empty($settings->certificate) ? '' : 'disabled' }}>
                        <i class="ti ti-send me-1"></i>{{ __('Submit to ZATCA') }}
                    </button>
                    <button type="button" class="btn btn-outline-warning" id="getProductionCsid"
                        {{ empty($settings->compliance_request_id) ? 'disabled' : '' }}>
                        <i class="ti ti-certificate me-1"></i>{{ __('Get Production CSID') }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    // Test Connection
    $('#testConnection').click(function() {
        var btn = $(this);
        btn.prop('disabled', true).html('<i class="ti ti-loader me-1"></i>{{ __("Testing...") }}');
        
        $.ajax({
            url: '{{ route("zatca.test-connection") }}',
            type: 'POST',
            data: { _token: '{{ csrf_token() }}' },
            success: function(response) {
                if (response.success) {
                    toastrs('Success', response.message, 'success');
                } else {
                    toastrs('Error', response.message, 'error');
                }
            },
            error: function(xhr) {
                toastrs('Error', xhr.responseJSON?.message || 'Connection failed', 'error');
            },
            complete: function() {
                btn.prop('disabled', false).html('<i class="ti ti-plug me-1"></i>{{ __("Test Connection") }}');
            }
        });
    });

    // Generate CSR
    $('#generateCsr').click(function() {
        var btn = $(this);
        btn.prop('disabled', true).html('<i class="ti ti-loader me-1"></i>{{ __("Generating...") }}');
        
        $.ajax({
            url: '{{ route("zatca.generate-csr") }}',
            type: 'POST',
            data: { _token: '{{ csrf_token() }}' },
            success: function(response) {
                if (response.success) {
                    $('#csrOutput').val(response.csr);
                    toastrs('Success', '{{ __("CSR generated successfully") }}', 'success');
                } else {
                    toastrs('Error', response.message, 'error');
                }
            },
            error: function(xhr) {
                toastrs('Error', xhr.responseJSON?.message || 'CSR generation failed', 'error');
            },
            complete: function() {
                btn.prop('disabled', false).html('<i class="ti ti-key me-1"></i>{{ __("Generate CSR") }}');
            }
        });
    });

    // Submit Onboarding
    $('#submitOnboarding').click(function() {
        var csr = $('#csrOutput').val();
        var otp = $('#zatcaOtp').val();
        
        if (!csr) {
            toastrs('Error', '{{ __("Please generate CSR first") }}', 'error');
            return;
        }
        if (!otp || otp.length !== 6) {
            toastrs('Error', '{{ __("Please enter valid 6-digit OTP") }}', 'error');
            return;
        }
        
        var btn = $(this);
        btn.prop('disabled', true).html('<i class="ti ti-loader me-1"></i>{{ __("Submitting...") }}');
        
        $.ajax({
            url: '{{ route("zatca.onboard") }}',
            type: 'POST',
            data: { 
                _token: '{{ csrf_token() }}',
                csr: csr,
                otp: otp
            },
            success: function(response) {
                if (response.success) {
                    toastrs('Success', response.message, 'success');
                    setTimeout(function() { location.reload(); }, 2000);
                } else {
                    toastrs('Error', response.message, 'error');
                }
            },
            error: function(xhr) {
                toastrs('Error', xhr.responseJSON?.message || 'Onboarding failed', 'error');
            },
            complete: function() {
                btn.prop('disabled', false).html('<i class="ti ti-send me-1"></i>{{ __("Submit to ZATCA") }}');
            }
        });
    });

    // Get Production CSID
    $('#getProductionCsid').click(function() {
        var btn = $(this);
        btn.prop('disabled', true).html('<i class="ti ti-loader me-1"></i>{{ __("Getting...") }}');
        
        $.ajax({
            url: '{{ route("zatca.production-csid") }}',
            type: 'POST',
            data: { _token: '{{ csrf_token() }}' },
            success: function(response) {
                if (response.success) {
                    toastrs('Success', response.message, 'success');
                    setTimeout(function() { location.reload(); }, 2000);
                } else {
                    toastrs('Error', response.message, 'error');
                }
            },
            error: function(xhr) {
                toastrs('Error', xhr.responseJSON?.message || 'Failed to get Production CSID', 'error');
            },
            complete: function() {
                btn.prop('disabled', false).html('<i class="ti ti-certificate me-1"></i>{{ __("Get Production CSID") }}');
            }
        });
    });
});
</script>
@endpush
