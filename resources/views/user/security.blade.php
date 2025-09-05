@extends('user.template')
@section('main-section')
    <style>
        .currency-box {
            background: linear-gradient(135deg,
                    oklch(62.7% 0.194 149.214),
                    oklch(72.7% 0.174 149.214)) !important;
            color: white !important;
        }
    </style>
    @php
        $isSmsEnabled = in_array('sms', $enabled2fa);
        $isWpEnabled = in_array('whatsapp', $enabled2fa);
        $isGoogle2faEnabled = in_array('google-authenticator', $enabled2fa);
    @endphp
    <div class="page-header">
        <div>
            <h2 class="main-content-title tx-24 mg-b-5"><strong>Security</strong></h2>
            <ol class="breadcrumb">
                <li class="breadcrumb-item">Manage your account security and privacy settings</li>
            </ol>
        </div>
        <div class="d-flex">
            <button class="btn custom-btn mr-2" id="removeCurrencyBtn">
                <i class="fas fa-shield-alt mr-2"></i> Security Report
            </button>
            <button class="btn custom-btn mr-2 text-white" style="background-color: red;">
                <i class="fas fa-exclamation-triangle mr-2"></i> Emergency Access
            </button>
        </div>
    </div>
    <div class="row" id="currencies-container">
        <div class="col-md-3 mb-4">
            <div class="currency-box p-4 shadow rounded-4 bg-light">
                <h6 class="font-weight-normal mb-3 d-flex align-items-center justify-content-between">
                    Security Score
                    <i class="fas fa-shield-alt text-white"></i>
                </h6>
                <p class="currency-value m-0">
                    <strong>98%</strong>
                </p>
                <p class="currency-value mb-0">
                    Excellent Security
                </p>
            </div>
        </div>
        <div class="col-md-3 mb-4">
            <div class="p-4 shadow rounded-4 bg-light">
                <h6 class="font-weight-normal mb-3 d-flex align-items-center justify-content-between">Two-Factor Auth
                    <i class="fas fa-mobile-alt" style="color: #165dfb"></i>
                </h6>
                <p class="currency-value m-0" style="color:oklch(.627 .194 149.214)">
                    <strong>Enabled</strong>
                </p>
                <p class="currency-value mb-0">
                    {{ implode(' + ', $selectedMethods) }}
                </p>
            </div>
        </div>
        <div class="col-md-3 mb-4">
            <div class="p-4 shadow rounded-4 bg-light">
                <h6 class="font-weight-normal mb-3 d-flex align-items-center justify-content-between">Active Sessions
                    <i class="fas fa-globe" style="color: #9810fa"></i>
                </h6>
                <p class="currency-value m-0">
                    <strong>4</strong>
                </p>
                <p class="currency-value mb-0 " style="color: #9810fa">
                    2 trusted devices
                </p>
            </div>
        </div>
        <div class="col-md-3 mb-4">
            <div class="p-4 shadow rounded-4 bg-light">
                <h6 class="font-weight-normal mb-3 d-flex align-items-center justify-content-between">Last Password Change
                    <i class="fas fa-key" style="color: #f44900"></i>
                </h6>
                <p class="currency-value m-0">
                    <strong>1d</strong>
                </p>
                <p class="currency-value mb-0 text-danger">
                    Strong password
                </p>
            </div>
        </div>
    </div>

    <div class="bg-light d-inline-flex p-1 rounded-pill">
        <a class="tab-btn btn btn-sm btn-light rounded-pill px-3 fw-500 me-1 active" data-tab="auth">Authentication</a>
        <a class="tab-btn btn btn-sm btn-light rounded-pill px-3 fw-500 me-1" data-tab="device">Devices</a>
        <a class="tab-btn btn btn-sm btn-light rounded-pill px-3 fw-500 me-1" data-tab="activity">Activity</a>
        <a class="tab-btn btn btn-sm btn-light rounded-pill px-3 fw-500" data-tab="privacy">Privacy</a>
    </div>

    <div class="row">
        <div class="col-lg-12">
            <div class="custom-card">
                <div class="row tab-content-item mt-2" id="auth">
                    <div class="col-md-6 mt-2 mb-3 mb-md-0">
                        <form id="changePasswordForm" action="{{ route('user.change-password') }}" method="POST">
                            @csrf
                            <div class="border-15 p-4 shadow-sm bg-white">
                                <h5 class="fw-semibold fw-500">Password & Authentication</h5>
                                <p class="text-muted mb-4">Manage your login credentials</p>

                                <div class="mb-3">
                                    <label for="currentPassword" class="form-label fw-500">Current Password</label>
                                    <input type="password" name="current_password" class="form-control bg-light rounded-3"
                                        id="currentPassword" placeholder="Enter current password">
                                    <small class="text-danger" id="current_password_error"></small>
                                </div>

                                <div class="mb-3">
                                    <label for="newPassword" class="form-label fw-500">New Password</label>
                                    <input type="password" name="new_password" class="form-control bg-light rounded-3"
                                        id="newPassword" placeholder="Enter new password">
                                    <small class="text-danger" id="new_password_error"></small>
                                </div>

                                <div class="mb-3">
                                    <label for="confirmPassword" class="form-label fw-500">Confirm New Password</label>
                                    <input type="password" name="new_password_confirmation"
                                        class="form-control bg-light rounded-3" id="confirmPassword"
                                        placeholder="Confirm new password">
                                    <small class="text-danger" id="new_password_confirmation_error"></small>
                                </div>

                                <div class="mb-3 p-3 bg-opacity-10 rounded-3" style="background-color: #eef6ff;">
                                    <h6 class="fw-semibold" style="color: #1c398e">Password Requirements</h6>
                                    <ul class="mb-0 text-primary small password-requirements">
                                        <li>At least 8 characters long</li>
                                        <li>Include uppercase and lowercase letters</li>
                                        <li>Include at least one number</li>
                                        <li>Include at least one special character</li>
                                    </ul>
                                </div>

                                <button class="btn bg-black text-white rounded-3 w-100 rounded py-2" type="submit">
                                    <i class="fas fa-lock"></i>&nbsp; Change Password
                                </button>
                            </div>
                        </form>
                    </div>
                    <div class="col-md-6 mt-2">
                        <div class="border-15 p-4 shadow-sm bg-white h-100">
                            <h5 class="fw-semibold">Two-Factor Authentication</h5>
                            <p class="text-muted mb-4">Add an extra layer of security</p>
                            <div class="d-flex flex-column border rounded mb-3 p-3">
                                <div class="d-flex align-items-center justify-content-between">
                                    <div>
                                        <i class="fas fa-mobile-alt text-primary me-2"></i>
                                        <span class="fw-semibold fw-500">SMS Authentication</span><br>
                                        <small class="text-muted">{{ $maskedNo }}</small>
                                    </div>
                                    <div class="d-flex align-items-center justify-content-end gap-2">
                                        <span
                                            class="mx-2 badge {{ $isSmsEnabled ? 'text-success border border-success' : 'text-secondary border border-secondary' }}">
                                            {{ $isSmsEnabled ? 'Enabled' : 'Disabled' }}
                                        </span>
                                        <label class="toggle-switch mb-0">
                                            <input type="checkbox" class="2fa-method-toggle" data-method="2"
                                                {{ $isSmsEnabled ? 'checked' : '' }}>
                                            <span class="slider round"></span>
                                        </label>
                                    </div>
                                </div>

                                <div class="otp-input-container mt-3 d-none w-50" id="otp-box-method-2">
                                    <div class="d-flex gap-2 justify-content-start" id="shared-otp-box">
                                        <input type="text" class="form-control otp-input mx-1" name="otp[]"
                                            maxlength="1">
                                        <input type="text" class="form-control otp-input mx-1" name="otp[]"
                                            maxlength="1">
                                        <input type="text" class="form-control otp-input mx-1" name="otp[]"
                                            maxlength="1">
                                        <input type="text" class="form-control otp-input mx-1" name="otp[]"
                                            maxlength="1">
                                        <button class="btn btn-primary btn-sm ms-3 verify-otp-btn" data-method="2">Verify
                                            OTP</button>
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex flex-column border rounded mb-3 p-3">
                                <div class="d-flex align-items-center justify-content-between">
                                    <div>
                                        <i class="fab fa-whatsapp text-success me-2"></i>
                                        <span class="fw-semibold fw-500">Whatsapp</span><br>
                                        <small class="text-muted">{{ $maskedNo }}</small>
                                    </div>
                                    <div class="d-flex align-items-center justify-content-end gap-2">
                                        <span
                                            class="mx-2 badge {{ $isWpEnabled ? 'text-success border border-success' : 'text-secondary border border-secondary' }}">
                                            {{ $isWpEnabled ? 'Enabled' : 'Disabled' }}
                                        </span>
                                        <label class="toggle-switch mb-0">
                                            <input type="checkbox" class="2fa-method-toggle" data-method="3"
                                                {{ $isWpEnabled ? 'checked' : '' }}>
                                            <span class="slider round"></span>
                                        </label>
                                    </div>
                                </div>
                                <div class="otp-input-container mt-3 d-none w-50" id="otp-box-method-3">
                                    <div class="d-flex gap-2 justify-content-start" id="shared-otp-box">
                                        <input type="text" class="form-control otp-input mx-1" maxlength="1"
                                            name="otp[]" />
                                        <input type="text" class="form-control otp-input mx-1" maxlength="1"
                                            name="otp[]" />
                                        <input type="text" class="form-control otp-input mx-1" maxlength="1"
                                            name="otp[]" />
                                        <input type="text" class="form-control otp-input mx-1" maxlength="1"
                                            name="otp[]" />
                                        <button class="btn btn-primary btn-sm ms-3 verify-otp-btn" data-method="3">Verify
                                            OTP</button>
                                    </div>
                                </div>

                            </div>

                            <div class="d-flex align-items-center justify-content-between p-3 border rounded mb-3">
                                <div>
                                    <i class="fas fa-key text-purple me-2"></i>
                                    <span class="fw-semibold fw-500">Authenticator App</span><br>
                                    <small class="text-muted">Google Authenticator</small>
                                </div>
                                <div class="d-flex align-items-center justify-content-end gap-2">
                                    <span
                                        class="mx-2 badge {{ $isGoogle2faEnabled ? 'text-success border border-success' : 'text-secondary border border-secondary' }}">
                                        {{ $isGoogle2faEnabled ? 'Enabled' : 'Disabled' }}
                                    </span>
                                    <label class="toggle-switch mb-0">
                                        <input type="checkbox" class="2fa-method-toggle" data-method="4"
                                            id="enable2faBtn" {{ $isGoogle2faEnabled ? 'checked' : '' }}>
                                        <span class="slider round"></span>
                                    </label>
                                </div>
                            </div>
                            <div class="d-flex align-items-center justify-content-between p-3 border rounded mb-3">
                                <div>
                                    <i class="fas fa-fingerprint text-danger me-2"></i>
                                    <span class="fw-semibold fw-500">Biometric Login</span><br>
                                    <small class="text-muted">Touch ID / Face ID</small>
                                </div>
                                <div class="d-flex align-items-center justify-content-end gap-2">
                                    <span class="mx-2 badge text-success border border-success">Enabled</span>&nbsp;
                                    <label class="toggle-switch mb-0">
                                        <input type="checkbox">
                                        {{-- <span class="slider round"></span> --}}
                                    </label>
                                </div>
                            </div>
                            <div class="d-grid">
                                <button class="btn btn-outline-secondary w-100 rounded" type="button">
                                    <i class="fas fa-key me-2"></i> Generate Backup Codes
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="row tab-content-item mt-2  d-none" id="device">
                    <div class="col-md-12 mt-2">
                        <div class="border-15 p-4 shadow-sm bg-white">
                            <h5 class="fw-semibold">Connected Devices</h5>
                            <p class="text-muted mb-4">Manage devices that have access to your account</p>
                            <div
                                class="d-flex justify-content-between align-items-center p-3 mb-3 border rounded bg-light-subtle">
                                <div class="d-flex align-items-start">
                                    <div
                                        class="border border-primary text-primary d-flex align-items-center justify-content-center rounded me-3 p-2 mx-2">
                                        <i class="fas fa-mobile-alt fs-5"></i>
                                    </div>
                                    <div>
                                        <div class="fw-semibold fw-500">iPhone 14 Pro</div>
                                        <div class="small text-muted">
                                            <i class="fas fa-map-marker-alt me-1"></i> New York, NY • Last active:
                                            2025-01-05
                                            14:30
                                        </div>
                                    </div>
                                </div>
                                <div class="text-end">
                                    <div class="">
                                        <span class="badge border border-success text-success mx-3">Trusted</span>
                                        <a href="#" class="text-decoration-none small mx-2">Remove Trust</a>
                                        <a href="#" class="text-danger text-decoration-none small mx-1">Revoke
                                            Access</a>
                                    </div>
                                </div>
                            </div>
                            <div
                                class="d-flex justify-content-between align-items-center p-3 mb-3 border rounded bg-light-subtle">
                                <div class="d-flex align-items-start">
                                    <div
                                        class="border border-success text-success d-flex align-items-center justify-content-center rounded me-3 p-2 mx-2">
                                        <i class="fas fa-mobile-alt fs-5"></i>
                                    </div>
                                    <div>
                                        <div class="fw-semibold fw-500">MacBook Pro</div>
                                        <div class="small text-muted">
                                            <i class="fas fa-map-marker-alt me-1"></i> New York, NY • Last active:
                                            2025-01-05
                                            09:15
                                        </div>
                                    </div>
                                </div>
                                <div class="text-end">
                                    <div class="">
                                        <span class="badge border border-success text-success mx-3">Trusted</span>
                                        <a href="#" class="text-decoration-none small mx-2">Remove Trust</a>
                                        <a href="#" class="text-danger text-decoration-none small mx-1">Revoke
                                            Access</a>
                                    </div>
                                </div>
                            </div>
                            <div
                                class="d-flex justify-content-between align-items-center p-3 mb-3 border rounded bg-light-subtle">
                                <div class="d-flex align-items-start">
                                    <div
                                        class="border border-purple text-purple d-flex align-items-center justify-content-center rounded me-3 p-2 mx-2">
                                        <i class="fas fa-globe fs-5"></i>
                                    </div>
                                    <div>
                                        <div class="fw-semibold fw-500">Chrome Browser</div>
                                        <div class="small text-muted">
                                            <i class="fas fa-map-marker-alt me-1"></i> Chicago, IL • Last active:
                                            2025-01-03
                                            18:20
                                        </div>
                                    </div>
                                </div>
                                <div class="text-end">
                                    <div class="">
                                        <a href="#" class="text-decoration-none small mx-2">Trust device</a>
                                        <a href="#" class="text-danger text-decoration-none small mx-1">Revoke
                                            Access</a>
                                    </div>
                                </div>
                            </div>
                            <div
                                class="d-flex justify-content-between align-items-center p-3 mb-3 border rounded bg-light-subtle">
                                <div class="d-flex align-items-start">
                                    <div
                                        class="border border-info text-info d-flex align-items-center justify-content-center rounded me-3 p-2 mx-2">
                                        <i class="fas fa-mobile-alt fs-5"></i>
                                    </div>
                                    <div>
                                        <div class="fw-semibold fw-500">Android Device</div>
                                        <div class="small text-muted">
                                            <i class="fas fa-map-marker-alt me-1"></i> Los Angeles, CA • Last active:
                                            2025-01-01 12:45
                                        </div>
                                    </div>
                                </div>
                                <div class="text-end">
                                    <div class="">
                                        <a href="#" class="text-decoration-none small mx-2">Trust device</a>
                                        <a href="#" class="text-danger text-decoration-none small mx-1">Revoke
                                            Access</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                {{-- <div class="row tab-content-item mt-2 d-none" id="device">
                    <div class="col-md-12 mt-2">
                        <div class="border-15 p-4 shadow-sm bg-white">
                            <h5 class="fw-semibold">Connected Devices</h5>
                            <p class="text-muted mb-4">Manage devices that have access to your account</p>
                            <div class="custom-div">

                                @forelse($devices as $device)
                                    <div class="remove-div">
                                        @php
                                            $iconClass = match ($device->device_type) {
                                                'mobile' => 'fas fa-mobile-alt',
                                                'tablet' => 'fas fa-tablet-alt',
                                                'desktop' => 'fas fa-desktop',
                                                'laptop' => 'fas fa-laptop',
                                                default => 'fas fa-globe',
                                            };
                                        @endphp
                                        <div
                                            class="d-flex justify-content-between align-items-center p-3 mb-3 border rounded bg-light-subtle">
                                            <div class="d-flex align-items-start">
                                                <div
                                                    class="border 
                                                        {{ $device->is_trusted ? 'border-success text-success' : 'border-info text-info' }} 
                                                        d-flex align-items-center justify-content-center rounded me-3 p-2 mx-2">
                                                    <i class="{{ $iconClass }} fs-5"></i>
                                                </div>
                                                <div>
                                                    <div class="fw-semibold fw-500">
                                                        {{ $device->device_name ?? 'Unknown Device' }}
                                                    </div>
                                                    <div class="small text-muted">
                                                        <i class="fas fa-map-marker-alt me-1"></i>
                                                        {{ $device->location ?? 'Unknown location' }}
                                                        • Last active:
                                                        {{ $device->last_active_at ? $device->last_active_at->format('Y-m-d H:i') : 'Never' }}
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="text-end">
                                                <div class="">
                                                    <span
                                                        class="badge border border-success text-success mx-3">Trusted</span>
                                                    <a href="javascript:void(0);"
                                                        class="text-decoration-none small mx-2 toggle-trust"
                                                        data-id="{{ $device->id }}">
                                                        Remove Trust
                                                    </a>
                                                

                                                    <span class="revoke-container" data-device-id="{{ $device->id }}">
                                                        @if ($device->revoked)
                                                            <span
                                                                class="badge border border-danger text-danger mx-3">Revoked</span>
                                                        @else
                                                            <a href="javascript:void(0);"
                                                                class="text-danger text-decoration-none small mx-1 revoke-access"
                                                                data-id="{{ $device->id }}">
                                                                Revoke Access
                                                            </a>
                                                        @endif
                                                    </span>



                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @empty
                                    <p class="text-muted">No devices connected yet.</p>
                                @endforelse
                            </div>

                        </div>
                    </div>
                </div> --}}

                <div class="row tab-content-item mt-2 d-none" id="activity">
                    <div class="col-md-12 mt-2">
                        <div class="border-15 p-4 shadow-sm bg-white">
                            <h5 class="fw-semibold">Security Activity</h5>
                            <p class="text-muted mb-4">Recent security events and login history</p>

                            @php
                                $logIcons = [
                                    'login' => [
                                        'icon' => 'fas fa-sign-in-alt',
                                        'color' => 'primary',
                                        'title' => 'Login',
                                    ],
                                    'password' => [
                                        'icon' => 'fas fa-key',
                                        'color' => 'success',
                                        'title' => 'Password Changed',
                                    ],
                                    '2fa' => [
                                        'icon' => 'fas fa-shield-alt',
                                        'color' => 'info',
                                        'title' => '2FA Activity',
                                    ],
                                ];
                            @endphp

                            <div id="activity-logs" style="max-height: 430px; overflow-y: auto;">
                                @foreach ($securityLogs as $index => $log)
                                    @php
                                        $type = $log['type'] ?? 'login';
                                        $statusText = ucfirst($log['status'] ?? 'Unknown');
                                        // echo $type;
                                        $status =
                                            $type === 'password' &&
                                            strtolower($log['status'] ?? '') === 'change_success'
                                                ? 'success'
                                                : (strtolower($log['status'] ?? '') === 'success'
                                                    ? 'success'
                                                    : 'danger');

                                        if ($type === 'password' && $statusText !== 'Change_success') {
                                            $icon = 'fas fa-exclamation-triangle text-danger'; // warning icon for failed password set
                                            $color = 'danger';
                                        } else {
                                            $icon = $logIcons[$type]['icon'] ?? 'fas fa-info-circle';
                                            $color = $logIcons[$type]['color'] ?? 'secondary';
                                        }
                                        $message = strtolower($log['message'] ?? '');

                                        if ($type === '2fa') {
                                            $methods = [
                                                'email' => 'Email 2FA',
                                                'sms' => 'SMS 2FA',
                                                'whatsapp' => 'WhatsApp 2FA',
                                                'google' => 'Google Authenticator 2FA',
                                            ];

                                            $method =
                                                collect($methods)->first(function ($_, $key) use ($message) {
                                                    return str_contains($message, $key);
                                                }) ?? '2FA';

                                            $title =
                                                $method .
                                                (str_contains($message, 'disable')
                                                    ? ' Disabled'
                                                    : (str_contains($message, 'enable')
                                                        ? ' Enabled'
                                                        : ' Activity'));

                                            if (str_contains(strtolower($message), 'disable')) {
                                                $title = $method . ' Disabled';
                                                $icon = 'fas fa-exclamation-triangle text-danger'; // red warning icon
                                                $color = 'danger';
                                                $status = 'danger';
                                            } elseif (str_contains(strtolower($message), 'enable')) {
                                                $title = $method . ' Enabled';
                                                $icon = 'fas fa-shield-alt text-success'; // green shield for enable
                                                $color = 'success';
                                                $status = 'success';
                                            } else {
                                                $title = $method . ' Activity';
                                                $icon = 'fas fa-shield-alt text-info';
                                                $color = 'info';
                                            }
                                        } elseif ($type === 'password') {
                                            $title =
                                                $statusText === 'Change_success'
                                                    ? 'Password Changed'
                                                    : 'Password Set Failed';
                                        } elseif ($type === 'login') {
                                            $title = $statusText === 'Success' ? 'login' : 'login Failed';
                                        } else {
                                            $title = $logIcons[$type]['title'] ?? ucfirst($type);
                                        }

                                        $time = \Carbon\Carbon::parse($log['timestamp'] ?? now())->format('Y-m-d H:i');
                                        $device = $log['agent'] ?? 'Unknown Device';
                                        $location = $log['ip'] ?? 'Unknown';
                                    @endphp

                                    <div class="activity-log {{ $index >= 5 ? 'd-none' : '' }}">
                                        <div
                                            class="d-flex justify-content-between align-items-center p-3 mb-3 border rounded bg-light-subtle">
                                            <div class="d-flex align-items-start">
                                                <div
                                                    class="border border-{{ $color }} text-{{ $color }} d-flex align-items-center justify-content-center rounded-circle me-3 p-2 mx-2">
                                                    <i class="{{ $icon }} fs-5"></i>
                                                </div>
                                                <div>
                                                    <div class="fw-semibold fw-500">{{ $title }}</div>
                                                    <div class="small text-muted">
                                                        <i class="fas fa-map-marker-alt me-1"></i>
                                                        {{ $device }} • {{ $location }}
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="text-end">
                                                <span
                                                    class="badge border border-{{ $status }} text-{{ $status }} mx-3">{{ $statusText }}</span>
                                                <small class="text-muted">{{ $time }}</small>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
                <div class="row tab-content-item mt-2 d-none" id="privacy">
                    <div class="col-md-6 mt-2 mb-3 mb-md-0">
                        <div class="border-15 p-4 shadow-sm bg-white h-100">
                            <h5 class="fw-semibold fw-500">Privacy Settings</h5>
                            <p class="text-muted mb-4">Control your data and privacy preferences</p>
                            <div class="d-flex align-items-center justify-content-between p-3 border rounded mb-3">
                                <div>
                                    <span class="fw-semibold fw-500">Data Sharing</span><br>
                                    <small class="text-muted">Share anonymous usage data</small>
                                </div>
                                <div class="d-flex align-items-center justify-content-end gap-2">
                                    <label class="toggle-switch mb-0">
                                        <input type="checkbox" checked>
                                        <span class="slider round"></span>
                                    </label>
                                </div>
                            </div>
                            <div class="d-flex align-items-center justify-content-between p-3 border rounded mb-3">
                                <div>
                                    <span class="fw-semibold fw-500">Marketing Emails</span><br>
                                    <small class="text-muted">Receive promotional emails</small>
                                </div>
                                <div class="d-flex align-items-center justify-content-end gap-2">
                                    <label class="toggle-switch mb-0">
                                        <input type="checkbox" checked>
                                        <span class="slider round"></span>
                                    </label>
                                </div>
                            </div>
                            <div class="d-flex align-items-center justify-content-between p-3 border rounded mb-3">
                                <div>
                                    <span class="fw-semibold fw-500">Location Tracking</span><br>
                                    <small class="text-muted">Allow location-based features</small>
                                </div>
                                <div class="d-flex align-items-center justify-content-end gap-2">
                                    <label class="toggle-switch mb-0">
                                        <input type="checkbox">
                                        <span class="slider round"></span>
                                    </label>
                                </div>
                            </div>
                            <div class="d-flex align-items-center justify-content-between p-3 border rounded mb-3">
                                <div>
                                    <span class="fw-semibold fw-500">Cookie preferences</span><br>
                                    <small class="text-muted">Manage cookie settings</small>
                                </div>
                                <div>
                                    <button class="btn custom-btn" id="removeCurrencyBtn">
                                        Configure
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 mt-2">
                        <div class="border-15 p-4 shadow-sm bg-white h-100 mb-4">
                            <h5 class="fw-semibold fw-500">Data Management</h5>
                            <p class="text-muted mb-4">Manage your personal data</p>
                            <div class="d-flex align-items-center justify-content-between p-3 border rounded mb-3">
                                <div>
                                    <i class="fas fa-download mr-2 text-primary"></i>
                                    <span class="fw-semibold fw-500">Download My Data</span>
                                </div>
                            </div>
                            <div class="d-flex align-items-center justify-content-between p-3 border rounded mb-3">
                                <div>
                                    <i class="fas fa-chart-line mr-2 text-success"></i>
                                    <span class="fw-semibold fw-500">Data Usage Report</span>
                                </div>
                            </div>
                            <div class="d-flex align-items-center justify-content-between p-3 border rounded mb-3">
                                <div>
                                    <i class="fas fa-user-shield mr-2 text-warning"></i>
                                    <span class="fw-semibold fw-500">Privacy Policy</span>
                                </div>
                            </div>
                            <hr>
                            <div class="d-grid">
                                <button class="btn btn-danger w-100 rounded-3 py-2" type="submit">
                                    <i class="fas fa-lock me-2"></i>&nbsp; Delete Account
                                </button>
                                <small class="text-muted">This action is permanent and cannot be undone</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="modal fade" id="google2faModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content p-3">
                <div class="modal-header">
                    <h5 class="modal-title">Enable Google Authenticator</h5>
                </div>
                <div class="modal-body" id="google2faModalBody">
                    <div class="text-center">Loading...</div>
                </div>
            </div>
        </div>
    </div>
@endsection
@section('scripts')
    <script>
        const buttons = document.querySelectorAll('.tab-btn');
        const contents = document.querySelectorAll('.tab-content-item');

        buttons.forEach(button => {
            button.addEventListener('click', () => {
                buttons.forEach(btn => btn.classList.remove('active'));
                contents.forEach(tab => tab.classList.add('d-none'));
                button.classList.add('active');
                const targetId = button.getAttribute('data-tab');
                document.getElementById(targetId).classList.remove('d-none');
            });
        });

        function showToast(type, message, duration = 3000) {
            Swal.fire({
                icon: type,
                title: message,
                toast: true,
                position: 'top-end',
                timer: duration,
                showConfirmButton: false
            });
        }

        $(document).ready(function() {
            $('#changePasswordForm').on('submit', function(e) {
                e.preventDefault();

                let form = $(this);
                let formData = form.serialize();
                let submitBtn = form.find('button[type="submit"]');
                submitBtn.prop('disabled', true).text('Processing...');

                $.ajax({
                    url: form.attr('action'),
                    method: "POST",
                    data: formData,
                    success: function(response) {
                        if (response.status === 'success') {
                            showToast('success', response.message);
                            form[0].reset();
                        }
                    },
                    error: function(xhr) {
                        submitBtn.prop('disabled', false).text('Change Password');
                        let res = xhr.responseJSON;
                        $('#current_password_error').text('');
                        $('#new_password_error').text('');
                        $('#new_password_confirmation_error').text('');

                        if (res.status === 'fail') {
                            showToast('error', res.message);
                        }
                        if (res.errors) {
                            $.each(res.errors, function(field, messages) {
                                $('#' + field + '_error').text(messages[0]).show()
                                    .delay(3000).fadeOut();
                            });
                        }
                    }
                });

                return false;
            });
        });

        $(document).on('click', '.2fa-verify-btn', function(e) {
            e.preventDefault();

            let otpDigits = [];
            $('input[name="otp[]"]').each(function() {
                otpDigits.push($(this).val());
            });

            let otp = otpDigits.join('');
            let deviceName = $('#user_device_name').val();

            if (otp.length !== 6 || !/^\d{6}$/.test(otp)) {
                showToast('error', 'Please enter a valid 6-digit OTP.');
                return;
            }

            $.ajax({
                url: '{{ route('user.google.2fa.verify') }}',
                method: 'POST',
                data: {
                    _token: '{{ csrf_token() }}',
                    otp: otp,
                    device_name: deviceName
                },
                success: function(response) {
                    showToast('success', response.message);
                    $('#google2faModal').modal('hide');
                    location.reload();
                },
                error: function(xhr) {
                    showToast('error', xhr.responseJSON?.message || 'OTP verification failed.');
                }
            });
        });

        $(document).on('input', '.otp-digit', function() {
            let value = $(this).val().replace(/\D/g, '');
            $(this).val(value);

            if (value.length === 1) {
                $(this).next('.otp-digit').focus();
            }
        });

        $(document).on('keydown', '.otp-digit', function(e) {
            if (e.key === 'Backspace' && $(this).val() === '') {
                $(this).prev('.otp-digit').focus();
            }

            if (e.key === 'Enter') {
                $('.2fa-verify-btn').trigger('click');
            }
        });

        $(document).on('change', '.2fa-method-toggle', function() {
            let isChecked = $(this).is(':checked');
            let method = $(this).data('method');

            if (isChecked && method == 4) {
                $.ajax({
                    url: '{{ route('user.2fa.setup') }}',
                    method: 'GET',
                    success: function(response) {
                        showToast('success', response.message);
                        $('#google2faModalBody').html(response.view);
                        $('#google2faModal').modal('show');
                    },
                    error: function(xhr) {
                        showToast('error', xhr.responseJSON?.message || 'Something went wrong!');
                        $('.2fa-method-toggle[data-method="4"]').prop('checked', false);
                    }
                });
            } else {
                $.ajax({
                    url: '{{ route('user.toggle.2fa.method') }}',
                    method: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        method: method,
                        action: isChecked ? 'enable' : 'disable'
                    },
                    success: function(response) {
                        showToast('success', response.message);
                        if (isChecked) {
                            $('#otp-box-method-' + method).removeClass(
                                'd-none');
                        } else {
                            $('#otp-box-method-' + method).addClass(
                                'd-none');
                            location.reload();
                        }
                    },
                    error: function(xhr) {
                        showToast('error', xhr.responseJSON?.message ||
                            'Something went wrong!');
                    }
                });
            }
        });

        $(document).on('input', '.otp-input', function() {
            if (this.value.length === 1) {
                $(this).next('.otp-input').focus();
            }
        });

        $(document).on('keydown', '.otp-input', function(e) {
            if (e.key === "Backspace" && !this.value) {
                $(this).prev('.otp-input').focus();
            }
        });

        $(document).on('click', '.verify-otp-btn', function() {
            let method = $(this).data('method');
            let otp = '';
            $('#shared-otp-box .otp-input').each(function() {
                otp += $(this).val();
            });

            if (otp.length !== 4) {
                showToast('error', 'Please enter a valid 4-digit OTP.');
                return;
            }

            $.ajax({
                url: '{{ route('user.verify.otp') }}',
                type: 'POST',
                data: {
                    _token: '{{ csrf_token() }}',
                    method: method,
                    otp: otp
                },
                success: function(response) {
                    if (response.success) {
                        showToast('success', response.message);
                        location.reload();
                    } else {
                        showToast('error', response.message || 'Something went wrong.');
                    }
                },
                error: function(xhr) {
                    showToast('error', xhr.responseJSON?.message || 'Something went wrong!');
                }
            });
        });

        $('#activity-logs').on('scroll', function() {
            if ($(this).scrollTop() + $(this).innerHeight() >= this.scrollHeight - 10) {
                $(this).find('.activity-log.d-none').slice(0, 5).removeClass('d-none');
            }
        });

        // $(document).on('click', '.toggle-trust', function() {
        //     let deviceId = $(this).data('id');
        //     let link = $(this);

        //     $.ajax({
        //         url: '/user/devices/' + deviceId + '/toggle-trust',
        //         type: 'POST',
        //         data: {
        //             _token: '{{ csrf_token() }}'
        //         },
        //         success: function(res) {
        //             if (res.status === 'success' && !res.is_trusted) {
        //                 link.closest('.remove-div').fadeOut(300, function() {
        //                     $(this).remove();

        //                     // After removing, check if any device entries remain
        //                     if ($('#device .custom-div .remove-div').length === 0) {
        //                         $('#device .custom-div').html(
        //                             '<p class="text-muted">No devices connected yet.</p>');
        //                     }
        //                 });
        //             }
        //         }
        //     });
        // });

        // $(document).on('click', '.revoke-access', function() {
        //     let deviceId = $(this).data('id');
        //     let link = $(this);

        //     Swal.fire({
        //         title: 'Are you sure?',
        //         text: "You are about to revoke access for this device.",
        //         icon: 'warning',
        //         showCancelButton: true,
        //         confirmButtonColor: '#d33',
        //         cancelButtonColor: '#3085d6',
        //         confirmButtonText: 'Yes, revoke it!'
        //     }).then((result) => {
        //         if (result.isConfirmed) {
        //             $.ajax({
        //                 url: '/user/devices/' + deviceId + '/revoke',
        //                 type: 'POST',
        //                 data: {
        //                     _token: '{{ csrf_token() }}'
        //                 },
        //                 success: function(res) {
        //                     if (res.status === 'success') {
        //                         Swal.fire('Revoked!',
        //                             'Access for this device has been revoked.', 'success');
        //                         // link.closest('.remove-div').fadeOut(300, function() {
        //                         //     $(this).remove();
        //                         //     if ($('#device .custom-div .remove-div').length ===
        //                         //         0) {
        //                         //         $('#device .custom-div').html(
        //                         //             '<p class="text-muted">No devices connected yet.</p>'
        //                         //             );
        //                         //     }
        //                         // });
        //                         $('.revoke-container[data-device-id="' + deviceId + '"]')
        //                             .html(
        //                                 '<span class="badge border border-danger text-danger mx-3">Revoked</span>'
        //                                 );


        //                     }
        //                 }
        //             });
        //         }
        //     });
        // });
    </script>
@endsection
