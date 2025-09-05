@extends('user.template')
@section('main-section')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        .custom-btn {
            border-radius: 10px;
        }
    </style>
    <div class="page-header">
        <div>
            <h2 class="main-content-title tx-24 mg-b-5"><strong>Support Center</strong></h2>
            <ol class="breadcrumb">
                <li class="breadcrumb-item">Get help and find answers to your questions</li>
            </ol>
        </div>
        <div class="d-flex">
            <button class="btn custom-btn mr-2 font-weight-bold" id="removeCurrencyBtn">
                <i class="fas fa-book mr-2 "></i>User Guide
            </button>
            <button class="btn custom-btn mr-2 text-white font-weight-bold" style="background-color: black;">
                <i class="fa-regular fa-message mr-2"></i> Contact Support
            </button>
        </div>
    </div>
    <div class="card p-4 mb-4 shadow-sm text-center border-0" id="banner">
        <h4 class="fw-bold mb-3 font-weight-bold">How can we help you today?</h4>
        <div class="d-flex justify-content-center mb-4">
            <div class="input-group w-50" style="max-width: 400px;">
                <button class="input-group-text bg-light border-0 py-1 px-2 search-btn" type="button">
                    <i class="bi bi-search text-muted"></i>
                </button>
                <input type="text" class="form-control bg-light border-0 py-1 px-2 search-input"
                    placeholder="Search for help articles, FAQs..." style="font-size: 0.9rem; height: 36px;">
            </div>
        </div>


        <div class="d-flex justify-content-center flex-wrap">
            <button class="btn btn-outline-dark btn-sm rounded-2 badge-button">Transfer Money</button>
            <button class="btn btn-outline-dark btn-sm rounded-2 badge-button">Reset Password</button>
            <button class="btn btn-outline-dark btn-sm rounded-2 badge-button">Account Verification</button>
            <button class="btn btn-outline-dark btn-sm rounded-2 badge-button">Security Settings</button>
            <button class="btn btn-outline-dark btn-sm rounded-2 badge-button">Mobile App</button>
        </div>
    </div>
    <div class="bg-light d-inline-flex p-1 rounded-pill mb-1">
        <a class="tab-btn btn btn-sm btn-light rounded-pill px-3 fw-500 me-1 active" data-tab="faq">FAQ</a>
        <a class="tab-btn btn btn-sm btn-light rounded-pill px-3 fw-500 me-1" data-tab="contact">Contact Us</a>
        <a class="tab-btn btn btn-sm btn-light rounded-pill px-3 fw-500 me-1" data-tab="ticket">My Tickets</a>
        <a class="tab-btn btn btn-sm btn-light rounded-pill px-3 fw-500" data-tab="resource">Resources</a>
    </div>
    <div class="row mt-2">
        <div class="col-lg-12">
            <div class="custom-card">
                <div class="tab-content-item mt-2" id="faq">
                    <div class="faq-box bg-white">
                        <div class="faq-section-title">
                            <i class="fas fa-user-friends"></i> Account Management
                        </div>
                        <div class="mb-3">
                            <div class="faq-question">How do I change my password?</div>
                            <div class="faq-answer">Go to Security settings and click 'Change Password'...</div>
                        </div>
                        <div class="mb-3">
                            <div class="faq-question">How do I update my profile information?</div>
                            <div class="faq-answer">Navigate to Profile settings to update your details...</div>
                        </div>
                        <div class="mb-0">
                            <div class="faq-question">How do I close my account?</div>
                            <div class="faq-answer">Contact our support team or use the account closure option...</div>
                        </div>
                    </div>
                    <div class="faq-box bg-white">
                        <div class="faq-section-title">
                            <i class="fa-regular fa-message mr-2"></i> Payments & Transfers
                        </div>
                        <div class="mb-3">
                            <div class="faq-question">How long do transfers take?</div>
                            <div class="faq-answer">Domestic transfers typically take 1-3 business days...</div>
                        </div>
                        <div class="mb-3">
                            <div class="faq-question">What are the transfer limits?</div>
                            <div class="faq-answer">Daily limits depend on your account type and verification level...</div>
                        </div>
                        <div class="mb-0">
                            <div class="faq-question">How do I cancel a transfer?</div>
                            <div class="faq-answer">Pending transfers can be cancelled within the first hour...</div>
                        </div>
                    </div>
                    <div class="faq-box bg-white">
                        <div class="faq-section-title">
                            <i class="fa-solid fa-exclamation-circle"></i> Security
                        </div>
                        <div class="mb-3">
                            <div class="faq-question">How do I enable two-factor authentication?</div>
                            <div class="faq-answer">Go to Security settings and follow the 2FA setup...</div>
                        </div>
                        <div class="mb-0">
                            <div class="faq-question">What should I do if I suspect fraud?</div>
                            <div class="faq-answer">Immediately contact our fraud team and freeze your account...</div>
                        </div>
                    </div>
                </div>
                <div class="row tab-content-item mt-2 d-none" id="contact">
                    <div class="col-md-6 mt-2 mb-3 mb-md-0">
                        <div class="border-15 p-4 shadow-sm bg-white h-100 contact-methods">
                            <h5 class="fw-semibold fw-500 mb-4">Choose Your Preferred Contact Method</h5>
                            <div class="d-flex align-items-center justify-content-between p-3 border rounded-4 mb-3">
                                <div class="d-flex align-items-start">
                                    <div class="mx-2">
                                        <div class="icon-box bg-primary-subtle text-primary">
                                            <i class="fa-regular fa-message"></i>
                                        </div>
                                    </div>
                                    <div>
                                        <span class="fw-semibold font-weight-bold">Live Chat</span><br>
                                        <small class="text-muted">Chat with our support team in real-time</small><br>
                                        <small class="text-muted">Available: 24/7 &nbsp;&nbsp; Response: Immediate</small>
                                    </div>
                                </div>
                                <button class="btn bg-black text-white font-weight-bold fs-14 rounded-3">Connect</button>
                            </div>
                            <div class="d-flex align-items-center justify-content-between p-3 border rounded-4 mb-3">
                                <div class="d-flex align-items-start">
                                    <div class="mx-2">
                                        <div class="icon-box bg-success-subtle text-success">
                                            <i class="fa-solid fa-phone"></i>
                                        </div>
                                    </div>
                                    <div>
                                        <span class="fw-semibold font-weight-bold">Phone Support</span><br>
                                        <small class="text-muted">Speak directly with our support
                                            representatives</small><br>
                                        <small class="text-muted">Available: Mon-Fri 8AM-8PM EST &nbsp;&nbsp; Response:
                                            Immediate</small>
                                    </div>
                                </div>
                                <button class="btn bg-black text-white font-weight-bold fs-14 rounded-3">Connect</button>
                            </div>
                            <div class="d-flex align-items-center justify-content-between p-3 border rounded-4 mb-3">
                                <div class="d-flex align-items-start">
                                    <div class="mx-2">
                                        <div class="icon-box bg-purple-subtle text-purple">
                                            <i class="fas fa-envelope"></i>
                                        </div>
                                    </div>
                                    <div>
                                        <span class="fw-semibold font-weight-bold">Email Support</span><br>
                                        <small class="text-muted">Send detailed inquiries via email</small><br>
                                        <small class="text-muted">Available: 24/7 &nbsp;&nbsp; Response: 2–4 hours</small>
                                    </div>
                                </div>
                                <button class="btn bg-black text-white font-weight-bold fs-14 rounded-3">Connect</button>
                            </div>
                            <div class="d-flex align-items-center justify-content-between p-3 border rounded-4">
                                <div class="d-flex align-items-start">
                                    <div class="mx-2">
                                        <div class="icon-box bg-warning-subtle text-warning">
                                            <i class="fas fa-video"></i>
                                        </div>
                                    </div>
                                    <div>
                                        <span class="fw-semibold font-weight-bold">Video Call</span><br>
                                        <small class="text-muted">Schedule a video call for complex issues</small><br>
                                        <small class="text-muted">Available: Mon-Fri 9AM-5PM EST &nbsp;&nbsp; Response:
                                            Scheduled</small>
                                    </div>
                                </div>
                                <button class="btn bg-black text-white font-weight-bold fs-14 rounded-3">Connect</button>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 mt-2">
                        <form id="contactForm" method="POST">
                            @csrf
                            <div class="p-4 shadow-sm bg-white border-15">
                                <h6 class="fw-semibold">Send us a Message</h6>
                                <p class="text-muted mb-4">We'll get back to you as soon as possible</p>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="name" class="form-label fw-700">Name</label>
                                        <input type="text" name="name" class="form-control bg-light rounded-2"
                                            id="name" placeholder="Your name">
                                        <small class="text-danger" id="name_error"></small>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="email" class="form-label fw-700">Email</label>
                                        <input type="email" name="email" class="form-control bg-light rounded-2"
                                            id="email" placeholder="your@email.com">
                                        <small class="text-danger" id="email_error"></small>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label for="category" class="form-label fw-700">Category</label>
                                    <select name="category" id="category" class="form-control bg-light rounded-2">
                                        <option>Select a category</option>
                                        <option value="1">Account issues</option>
                                        <option value="1">Account issues</option>
                                        <option value="1">Account issues</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label for="subject" class="form-label fw-700">Subject</label>
                                    <input type="text" name="subject" class="form-control bg-light rounded-2"
                                        id="subject" placeholder="Brief description of your issue">
                                    <small class="text-danger" id="subject_error"></small>
                                </div>
                                <div class="mb-3">
                                    <label for="message" class="form-label fw-700">Message</label>
                                    <textarea name="message" class="form-control bg-light rounded-2" id="message" rows="2"
                                        placeholder="Please describe your issue in detail..."></textarea>
                                    <small class="text-danger" id="message_error"></small>
                                </div>
                                <div class="mb-3">
                                    <label for="priority" class="form-label fw-700">Priority</label>
                                    <select name="priority" id="priority" class="form-control bg-light rounded-2">
                                        <option>Select priority</option>
                                        <option value="1">Low</option>
                                        <option value="1">High</option>
                                        <option value="1">Medium</option>
                                    </select>
                                </div>
                                <button class="btn bg-black text-white fs-14 w-100 rounded-3 py-2 font-weight-bold"
                                    type="submit">
                                    <i class="fas fa-envelope mr-2"></i> Send Message
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                <div class="row tab-content-item mt-2 d-none" id="ticket">
                    <div class="col-md-12 mt-2">
                        <div class="border-15 p-4 shadow-sm bg-white h-100">
                            <h5 class="fw-semibold mb-1">Support Tickets</h5>
                            <p class="text-muted mb-4">Track your support requests</p>

                            <!-- Ticket 1 -->
                            <div class="d-flex align-items-center justify-content-between border rounded-4 p-3 mb-3">
                                <div class="d-flex align-items-center">
                                    <div class="rounded-circle d-flex align-items-center justify-content-center mr-3"
                                        style="width: 36px; height: 36px; background-color: #ffe8e0;">
                                        <i class="fas fa-exclamation text-danger"></i>
                                    </div>
                                    <div>
                                        <div class="fw-semibold">Transfer Issue</div>
                                        <div class="text-muted small">#TK-001 • Payments</div>
                                    </div>
                                </div>
                                <div class="text-end ticket-status">
                                    <span class="badge bg-danger text-white rounded-2 px-3 py-1 mb-1">high</span>
                                    <small class="text-muted">Updated 2025-01-05</small>
                                </div>
                            </div>

                            <!-- Ticket 2 -->
                            <div class="d-flex align-items-center justify-content-between border rounded-4 p-3 mb-3">
                                <div class="d-flex align-items-center">
                                    <div class="rounded-circle d-flex align-items-center justify-content-center mr-3"
                                        style="width: 36px; height: 36px; background-color: #eaf1ff;">
                                        <i class="fa-regular fa-clock" style="color: #007bff;"></i>
                                    </div>
                                    <div>
                                        <div class="fw-semibold">Account Verification</div>
                                        <div class="text-muted small">#TK-002 • Account</div>
                                    </div>
                                </div>
                                <div class="text-end ticket-status">
                                    <span class="badge bg-dark text-white rounded-2 px-3 py-1 mb-1">medium</span>
                                    <small class="text-muted">Updated 2025-01-05</small>
                                </div>
                            </div>

                            <!-- Ticket 3 -->
                            <div class="d-flex align-items-center justify-content-between border rounded-4 p-3">
                                <div class="d-flex align-items-center">
                                    <div class="rounded-circle d-flex align-items-center justify-content-center mr-3"
                                        style="width: 36px; height: 36px; background-color: #e7f7ee;">
                                        <i class="fas fa-check-circle text-success"></i>
                                    </div>
                                    <div>
                                        <div class="fw-semibold">Password Reset</div>
                                        <div class="text-muted small">#TK-003 • Security</div>
                                    </div>
                                </div>
                                <div class="text-end ticket-status">
                                    <span class="badge bg-secondary text-white rounded-2 px-3 py-1 mb-1">low</span>
                                    <small class="text-muted">Updated 2025-01-04</small>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
                <div class="row tab-content-item mt-2 d-none" id="resource">
                    <div class="col-md-4">
                        <div class="resource-card d-flex align-items-start p-3 rounded-3 shadow-sm h-100 bg-white">
                            <i class="fas fa-book fa-lg text-primary mr-3 mt-3"></i>
                            <div>
                                <div class="fw-semibold">User Guide</div>
                                <small class="text-muted">Complete guide to using our platform</small>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="resource-card d-flex align-items-start p-3 rounded-3 shadow-sm h-100 bg-white">
                            <i class="fas fa-video fa-lg  mr-3 mt-3" style="color: #6b5bff;"></i>
                            <div>
                                <div class="fw-semibold">Video Tutorials</div>
                                <small class="text-muted">Step-by-step video walkthroughs</small>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="resource-card d-flex align-items-start p-3 rounded-3 shadow-sm h-100 bg-white">
                            <i class="fa-regular fa-file-lines text-success fa-lg mr-3 mt-3"></i>
                            <div>
                                <div class="fw-semibold">API Documentation</div>
                                <small class="text-muted">Technical documentation for developers</small>
                            </div>
                        </div>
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
