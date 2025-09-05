@extends('user.template')
@section('main-section')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <div class="page-header">
        <div>
            <h2 class="main-content-title tx-24 mg-b-5"><strong>Organization Profile</strong></h2>
            <ol class="breadcrumb">
                <li class="breadcrumb-item">Manage your corporate account and team members</li>
            </ol>
        </div>
        <div class="d-flex">
            <button class="btn custom-btn mr-2" id="removeCurrencyBtn">
                <i class="fas fa-cog mr-2"></i> Account Settings
            </button>
            <button class="btn custom-btn mr-2 text-white" style="background-color: black;">
                <i class="fas fa-user-plus mr-2"></i> Add User
            </button>
        </div>
    </div>
    <div class="card p-4 mb-4 shadow-sm" id="banner">
        <div class="row align-items-center">
            <div class="col-md-4 d-flex align-items-center mb-3 mb-md-0">
                <div class="mx-3">
                    <div class="d-flex align-items-center justify-content-center bg-gradient-primary text-white rounded p-3"
                        style="width: 60px; height: 60px;">
                        <i class="fas fa-building fa-2x"></i>
                    </div>
                </div>
                <div>
                    <h6 class="mb-1"><strong> TechCorp Solutions Ltd. </strong> <span
                            class="badge blur-badge ms-2 text-primary">Enterprise</span>
                    </h6>
                    <div class="text-muted small mb-2"><i class="fas fa-industry me-1"></i> Technology Services</div>
                    <div class="text-muted small"><i class="fas fa-map-marker-alt me-1"></i> 500 Business Plaza, New York,
                        NY 10001</div>
                </div>
            </div>

            <div class="col-md-4 mb-3 mb-md-0">
                <div class="text-muted small mb-3"><i class="fas fa-envelope me-1"></i> finance@techcorp.com</div>
                <div class="text-muted small"><i class="fas fa-calendar-alt me-1"></i> Est. 2018-03-15</div>
            </div>

            <div class="col-md-4 text-md-end">
                <div class="text-muted small mb-3"><i class="fas fa-phone me-1"></i> +1 (555) 987-6543</div>
                <div class="text-muted small"><i class="fas fa-credit-card me-1"></i> $2.5M/month</div>
            </div>
        </div>
    </div>
    <div class="bg-light d-inline-flex p-1 rounded-pill mb-1">
        <a class="tab-btn btn btn-sm btn-light rounded-pill px-3 fw-500 me-1 active"
            data-tab="organization">Organization</a>
        <a class="tab-btn btn btn-sm btn-light rounded-pill px-3 fw-500 me-1" data-tab="profile">My Profile</a>
        <a class="tab-btn btn btn-sm btn-light rounded-pill px-3 fw-500 me-1" data-tab="team">Team Management</a>
        <a class="tab-btn btn btn-sm btn-light rounded-pill px-3 fw-500" data-tab="permissions">Permissions</a>
    </div>
    <div class="row">
        <div class="col-lg-12">
            <div class="custom-card">
                <div class="row tab-content-item mt-2" id="organization">
                    <div class="col-md-6 mt-2 mb-3 mb-md-0">
                        <form id="companyOrganization" action="{{ route('user.change-password') }}" method="POST">
                            @csrf
                            <div class="p-4 shadow-sm bg-white border-15">
                                <h6 class="fw-semibold">Company Information</h6>
                                <p class="text-muted mb-4">Update your organization details</p>
                                <div class="mb-3">
                                    <label for="company_name" class="form-label fw-500">Company Name</label>
                                    <input type="text" name="company_name" class="form-control bg-light rounded-3"
                                        id="company_name" placeholder="Enter company name">
                                    <small class="text-danger" id="company_name_error"></small>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="reg_number" class="form-label fw-500">Registration Number</label>
                                        <input type="text" name="registration_number"
                                            class="form-control bg-light rounded-3" id="reg_number"
                                            placeholder="Enter registration number">
                                        <small class="text-danger" id="registration_number_error"></small>
                                    </div>

                                    <div class="col-md-6 mb-3">
                                        <label for="tax_id" class="form-label fw-500">Tax ID</label>
                                        <input type="text" name="tax_id" class="form-control bg-light rounded-3"
                                            id="tax_id" placeholder="Enter tax number">
                                        <small class="text-danger" id="tax_id_error"></small>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="industry" class="form-label fw-500">Industry</label>
                                    <input type="text" name="industry" class="form-control bg-light rounded-3"
                                        id="industry" placeholder="Enter industry name">
                                    <small class="text-danger" id="industry_error"></small>
                                </div>
                                <div class="mb-3">
                                    <label for="website" class="form-label fw-500">Website</label>
                                    <input type="text" name="website" class="form-control bg-light rounded-3"
                                        id="website" placeholder="Enter website">
                                    <small class="text-danger" id="website_error"></small>
                                </div>
                                <button class="btn bg-black text-white w-100 rounded-2 py-2" type="submit">
                                    Save Changes
                                </button>
                            </div>
                        </form>
                    </div>
                    <div class="col-md-6 mt-2">
                        <form id="companyOrganization" action="{{ route('user.change-password') }}" method="POST">
                            @csrf
                            <div class="p-4 shadow-sm bg-white border-15">
                                <h6 class="fw-semibold">Contact & Address</h6>
                                <p class="text-muted mb-4">Update contact information</p>
                                <div class="mb-3">
                                    <label for="email" class="form-label fw-500">Email Address</label>
                                    <input type="text" name="email" class="form-control bg-light rounded-3"
                                        id="email" placeholder="Enter email">
                                    <small class="text-danger" id="email_error"></small>
                                </div>
                                <div class="mb-3">
                                    <label for="phone_number" class="form-label fw-500">Phone Number</label>
                                    <input type="text" name="phone_number" class="form-control bg-light rounded-3"
                                        id="phone_number" placeholder="Enter phone number">
                                    <small class="text-danger" id="phone_number_error"></small>
                                </div>
                                <div class="mb-3">
                                    <label for="business_address" class="form-label fw-500">Business Address</label>
                                    <input type="text" name="business_address" class="form-control bg-light rounded-3"
                                        id="business_address" placeholder="Enter business address name">
                                    <small class="text-danger" id="business_address_error"></small>
                                </div>
                                <div class="mb-3">
                                    <label for="operating_countries" class="form-label fw-500">Operating Countries</label>
                                    <input type="text" name="operating_countries"
                                        class="form-control bg-light rounded-3" id="operating_countries"
                                        placeholder="Enter operating countries">
                                    <small class="text-danger" id="operating_countries_error"></small>
                                </div>
                                <button class="btn bg-black w-100 text-white rounded-2 py-2" type="submit">
                                    Update Information
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                <div class="row tab-content-item mt-2 d-none" id="profile">
                    <div class="col-md-6 mt-2 mb-3 mb-md-0">
                        <form id="personalInfoForm" method="POST">
                            @csrf
                            <div class="border-15 p-4 shadow-sm bg-white">
                                <h6 class="fw-semibold">Personal Information</h6>
                                <p class="text-muted mb-4">Your individual profile details</p>
                                <div class="d-flex align-items-center mb-3">
                                    <!-- User Photo -->
                                    <img src="{{ asset('assets/images/profile.png') }}" alt="User Photo"
                                        class="rounded-circle mr-3" style="width: 60px; height: 60px;">

                                    <!-- User Info -->
                                    <div>
                                        <div class="font-weight-bold">John Smith</div>
                                        <div class="text-muted">Finance Director</div>
                                        <span class="badge bg-dark text-white mt-1">
                                            <i class="fas fa-crown mr-1"></i> Admin
                                        </span>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label for="full_name" class="form-label fw-500">Full Name</label>
                                    <input type="text" name="full_name" class="form-control bg-light rounded-3"
                                        id="full_name" placeholder="Enter full name">
                                    <small class="text-danger" id="full_name_error"></small>
                                </div>
                                <div class="mb-3">
                                    <label for="email_address" class="form-label fw-500">Email Address</label>
                                    <input type="text" name="email_address" class="form-control bg-light rounded-3"
                                        id="email_address" placeholder="Enter email address">
                                    <small class="text-danger" id="email_address_error"></small>
                                </div>
                                <div class="mb-3">
                                    <label for="role" class="form-label fw-500">Role</label>
                                    <input type="text" name="role" class="form-control bg-light rounded-3"
                                        id="role" placeholder="Enter role name">
                                    <small class="text-danger" id="role_error"></small>
                                </div>
                                <div class="mb-3">
                                    <label for="department" class="form-label fw-500">Department</label>
                                    <input type="text" name="department" class="form-control bg-light rounded-3"
                                        id="department" placeholder="Enter department">
                                    <small class="text-danger" id="department_error"></small>
                                </div>
                                <button class="btn btn-dark w-100 rounded py-2" type="submit">
                                    Update Profile
                                </button>
                            </div>
                        </form>
                    </div>
                    <div class="col-md-6 mt-2">
                        <div class="border-15 p-4 shadow-sm bg-white h-100">
                            <h6 class="fw-semibold">Account Access</h6>
                            <p class="text-muted mb-3">Your permissions and access levels</p>
                            <div class="row align-items-center justify-content-between mb-3">
                                <div class="col-md-4">
                                    <span class="mb-0">Member since</span>
                                </div>
                                <div class="col-md-4 text-md-end text-center small">
                                    <i class="fas fa-calendar-alt me-1"></i> 2023-01-15
                                </div>
                            </div>
                            <div class="row align-items-center justify-content-between mb-3">
                                <div class="col-md-4">
                                    <span class="mb-0">Last Login</span>
                                </div>
                                <div class="col-md-4 text-md-end text-center small">
                                    <i class="fas fa-calendar-alt me-1"></i> 2023-01-15
                                </div>
                            </div>
                            <hr>
                            <h6>Current Permissions</h6>
                            <div class="d-flex align-items-center justify-content-between"
                                style="background-color: #e0edff; padding: 12px; border-radius: 6px;">
                                <div>
                                    <span class="fw-semibold" style="color: #2563eb;"><strong>Initiate
                                            Transactions</strong></span><br>
                                    <small style="color: #2563eb;">Can create transactions that require
                                        approval</small>
                                </div>
                                <i class="bi bi-shield-lock" style="color: #2563eb;"></i>
                            </div>
                            <div class="d-flex align-items-center justify-content-between mt-4"
                                style="background-color: #e6fbee; padding: 12px; border-radius: 6px;">
                                <div>
                                    <span class="fw-semibold" style="color: #16a34a;"><strong>Approve
                                            Transactions</strong></span><br>
                                    <small style="color: #16a34a;">Can approve transactions initiated by others</small>
                                </div>
                                <i class="bi bi-shield-check" style="color: #16a34a;"></i>
                            </div>
                            <div class="d-flex align-items-center justify-content-between mt-4"
                                style="background-color: #f5e9fe; padding: 12px; border-radius: 6px;">
                                <div>
                                    <span class="fw-semibold"
                                        style="color: #9333ea;"><strong>Administrator</strong></span><br>
                                    <small style="color: #9333ea;">Full access including user management</small>
                                </div>
                                <i class="bi bi-shield-lock-fill" style="color: #9333ea;"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="row tab-content-item mt-2 d-none" id="team">
                    <div class="col-md-12 mt-2 mb-3 mb-md-0">
                        <form id="personalInfoForm" method="POST">
                            @csrf
                            <div class="border-15 p-4 shadow-sm bg-white">
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <div>
                                        <h6 class="fw-semibold mb-1">Team Management</h6>
                                        <p class="text-muted mb-0 small">Manage organization members and their permissions
                                        </p>
                                    </div>
                                    <button type="button" class="btn bg-black font-weight-bold text-white b-radius">
                                        <i class="bi bi-person-plus mr-1"></i>
                                        Add Team Member
                                    </button>
                                </div>
                                <div class="table-responsive">
                                    <table class="table mt-5">
                                        <thead>
                                            <tr>
                                                <th scope="col">Member</th>
                                                <th scope="col">Role</th>
                                                <th scope="col">Department</th>
                                                <th scope="col">Permissions</th>
                                                <th scope="col">Status</th>
                                                <th scope="col">Last Login</th>
                                                <th scope="col">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <th scope="row">
                                                    <div class="d-flex align-items-center">
                                                        <img src="{{ asset('assets/images/profile.png') }}"
                                                            alt="User Image" class="rounded-circle me-2"
                                                            style="width: 35px; height: 35px;">
                                                        <div class="ml-2">
                                                            <div class="fw-bold">Sarah Johnson</div>
                                                            <div class="text-muted small">sarah.johnson@techcorp.com</div>
                                                        </div>
                                                    </div>
                                                </th>
                                                <td>Treasury Manager</td>
                                                <td>Finance</td>
                                                <td>
                                                    <span
                                                        class="badge text-black border border-dark bg-white px-2 py-1">Initiator</span>
                                                </td>

                                                <td>
                                                    <span
                                                        class="badge text-white border border-dark bg-dark px-2 py-1">active</span>
                                                </td>
                                                <td>2025-01-05 10:15</td>
                                                <td class="">
                                                    <a href="#" class="text-dark mx-2" title="Edit">
                                                        <i class="bi bi-pencil-square"></i>
                                                    </a>
                                                    <a href="#" class="text-dark mx-2" title="View">
                                                        <i class="bi bi-eye"></i>
                                                    </a>
                                                    <a href="#" class="text-danger mx-2" title="Delete">
                                                        <i class="bi bi-trash"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                            <tr>
                                                <th scope="row">
                                                    <div class="d-flex align-items-center">
                                                        <img src="{{ asset('assets/images/profile.png') }}"
                                                            alt="User Image" class="rounded-circle me-2"
                                                            style="width: 35px; height: 35px;">
                                                        <div class="ml-2">
                                                            <div class="fw-bold">Emma Davis</div>
                                                            <div class="text-muted small">emma.davis@techcorp.com</div>
                                                        </div>
                                                    </div>
                                                </th>
                                                <td>Accounts Payable</td>
                                                <td>Finance</td>
                                                <td><span
                                                        class="badge text-black border border-dark bg-white px-2 py-1">View
                                                        Only</span></td>
                                                <td> <span
                                                        class="badge text-white border border-dark bg-dark px-2 py-1">active</span>
                                                </td>
                                                <td>2025-01-04 16:45</td>
                                                <td class="">
                                                    <a href="#" class="text-dark mx-2" title="Edit">
                                                        <i class="bi bi-pencil-square"></i>
                                                    </a>
                                                    <a href="#" class="text-dark mx-2" title="View">
                                                        <i class="bi bi-eye"></i>
                                                    </a>
                                                    <a href="#" class="text-danger mx-2" title="Delete">
                                                        <i class="bi bi-trash"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                            <tr>
                                                <th scope="row">
                                                    <div class="d-flex align-items-center">
                                                        <img src="{{ asset('assets/images/profile.png') }}"
                                                            alt="User Image" class="rounded-circle me-2"
                                                            style="width: 35px; height: 35px;">
                                                        <div class="ml-2">
                                                            <div class="fw-bold">David Wilson</div>
                                                            <div class="text-muted small">david.wilson@techcorp.com</div>
                                                        </div>
                                                    </div>
                                                </th>
                                                <td>Financial Analyst</td>
                                                <td>Finance</td>
                                                <td>
                                                    <span
                                                        class="badge text-black border border-dark bg-white px-2 py-1">Initiator</span>
                                                </td>
                                                <td> <span
                                                        class="badge text-black border border-light bg-light px-2 py-1">pending</span>
                                                </td>
                                                <td>Never</td>
                                                <td class="">
                                                    <a href="#" class="text-dark mx-2" title="Edit">
                                                        <i class="bi bi-pencil-square"></i>
                                                    </a>
                                                    <a href="#" class="text-dark mx-2" title="View">
                                                        <i class="bi bi-eye"></i>
                                                    </a>
                                                    <a href="#" class="text-danger mx-2" title="Delete">
                                                        <i class="bi bi-trash"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                            <tr>
                                                <th scope="row">
                                                    <div class="d-flex align-items-center">
                                                        <img src="{{ asset('assets/images/profile.png') }}"
                                                            alt="User Image" class="rounded-circle me-2"
                                                            style="width: 35px; height: 35px;">
                                                        <div class="ml-2">
                                                            <div class="fw-bold">Emma Davis</div>
                                                            <div class="text-muted small">emma.davis@techcorp.com</div>
                                                        </div>
                                                    </div>
                                                </th>
                                                <td>CFO</td>
                                                <td>Executive</td>
                                                <td><span
                                                        class="badge text-white border border-dark bg-dark px-2 py-1">Admin</span>
                                                </td>
                                                <td>
                                                    <span
                                                        class="badge text-white border border-dark bg-dark px-2 py-1">active</span>
                                                </td>
                                                <td>2025-01-05 09:30</td>
                                                <td class="">
                                                    <a href="#" class="text-dark mx-2" title="Edit">
                                                        <i class="bi bi-pencil-square"></i>
                                                    </a>
                                                    <a href="#" class="text-dark mx-2" title="View">
                                                        <i class="bi bi-eye"></i>
                                                    </a>
                                                    <a href="#" class="text-danger mx-2" title="Delete">
                                                        <i class="bi bi-trash"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                <div class="row tab-content-item mt-2 d-none" id="permissions">
                    <div class="col-md-6 mt-2 mb-3 mb-md-0">
                        <div class="border-15 p-4 shadow-sm bg-white h-100">
                            <h6 class="fw-semibold">Permission Levels</h6>
                            <p class="text-muted mb-3">Understand different access levels in your organization</p>
                            <div class="d-flex align-items-center justify-content-between"
                                style="background-color: #bac1ca; padding: 12px; border-radius: 6px;">
                                <div>
                                    <span class="fw-semibold" style="color: #3e485c;"><strong>View
                                            Only</strong></span><br>
                                    <small style="color: #3e485c;">Can view transactions and balances only</small>
                                </div>
                                <i class="bi bi-shield-lock" style="color: #2563eb;"></i>
                            </div>
                            <div class="d-flex align-items-center justify-content-between mt-4"
                                style="background-color: #e0edff; padding: 12px; border-radius: 6px;">
                                <div>
                                    <span class="fw-semibold" style="color: #2563eb;"><strong>Initiate
                                            Transactions</strong></span><br>
                                    <small style="color: #2563eb;">Can create transactions that require approval</small>
                                </div>
                                <i class="bi bi-shield-check" style="color: #16a34a;"></i>
                            </div>
                            <div class="d-flex align-items-center justify-content-between mt-4"
                                style="background-color: #e6fbee; padding: 12px; border-radius: 6px;">
                                <div>
                                    <span class="fw-semibold" style="color: #16a34a;"><strong>Approve
                                            Transactions</strong></span><br>
                                    <small style="color: #16a34a;">Can create transactions that require approval</small>
                                </div>
                                <i class="bi bi-shield-check" style="color: #16a34a;"></i>
                            </div>
                            <div class="d-flex align-items-center justify-content-between mt-4"
                                style="background-color: #f5e9fe; padding: 12px; border-radius: 6px;">
                                <div>
                                    <span class="fw-semibold"
                                        style="color: #9333ea;"><strong>Administrator</strong></span><br>
                                    <small style="color: #9333ea;">Full access including user management</small>
                                </div>
                                <i class="bi bi-shield-lock-fill" style="color: #9333ea;"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 mt-2">
                        <form id="companyOrganization" method="POST">
                            @csrf
                            <div class="border-15 p-4 shadow-sm bg-white">
                                <h6 class="fw-semibold">Approval Workflow</h6>
                                <p class="text-muted mb-4">Configure transaction approval requirements</p>
                                <div class="d-flex justify-content-between align-items-center mb-3 approval-section">
                                    <div>
                                        <span class="fw-500">Require Approval for Transactions</span>
                                        <p class="text-muted mb-1">Transactions above threshold need approval</p>
                                    </div>
                                    <label class="switch">
                                        <input type="checkbox" checked>
                                        <span class="slider round"></span>
                                    </label>
                                </div>

                                <div class="mb-3">
                                    <label for="phone_number" class="form-label fw-500">Approval Threshold</label>
                                    <select name="dual_approval_threshold" id="dual_approval_threshold"
                                        class="form-control bg-light">
                                        <option value="100">$100</option>
                                        <option value="200">$200</option>
                                        <option value="300">$300</option>
                                    </select>
                                </div>
                                <div class="d-flex justify-content-between align-items-center mb-3 approval-section">
                                    <div>
                                        <span class="fw-500">Dual Approval</span>
                                        <p class="text-muted mb-1">Require two approvers for high-value transactions</p>
                                    </div>
                                    <label class="switch">
                                        <input type="checkbox" checked>
                                        <span class="slider round"></span>
                                    </label>
                                </div>
                                <div class="mb-3">
                                    <label for="dual_approval_threshold" class="form-label fw-500">Dual Approval
                                        Threshold</label>
                                    <select name="dual_approval_threshold" id="dual_approval_threshold"
                                        class="form-control bg-light">
                                        <option value="100">$100</option>
                                        <option value="200">$200</option>
                                        <option value="300">$300</option>
                                    </select>
                                </div>
                            </div>
                        </form>
                    </div>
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
    </script>
@endsection
