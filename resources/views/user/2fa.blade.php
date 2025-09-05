<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta content="width=device-width, initial-scale=1, shrink-to-fit=no" name="viewport">
    <meta name="description" content="Simple Bank">
    <meta name="author" content="mj">
    <title>2fa</title>
    <link href="{{ asset('assets/css/style.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/css/custom-style.css') }}" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .bg-light-success {
            background-color: #d4edda;
        }

        .bg-light-primary {
            background-color: #cce5ff;
        }

        .hover-shadow:hover {
            box-shadow: 0 0 12px rgba(0, 0, 0, 0.1);
        }
    </style>
</head>

<body>
    <div id="global-loader">
        <img src="{{ asset('assets/img/loader.svg') }}" class="loader-img" alt="Loader">
    </div>
    <div class="page main-signin-wrapper">
        <div class="row justify-content-center mt-5">
            <div class="col-md-3">
                <div class="card shadow-lg rounded-lg">
                    <div class="card-body text-center p-5" id="method-step">
                        <form method="POST" action="{{ route('user.2fa.code.send') }}" id="selectMethodForm">
                            @csrf
                            <h3 class="mb-3">Choose Verification Method</h3>
                            <p class="text-muted small mb-4">Select how you'd like to receive your verification code</p>

                            @if (session('fail'))
                                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                    {{ session('fail') }}
                                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                        <span aria-hidden="true">&times;</span>
                                    </button>
                                </div>
                            @endif
                            <label for="emailOption"
                                class="form-check mb-3 p-3 border rounded d-flex align-items-center hover-shadow w-100"
                                style="cursor: pointer;">
                                <input class="form-check-input mt-0" type="radio" name="method" id="emailOption"
                                    value="email" checked>
                                <div class="d-flex align-items-center">
                                    <div class="rounded-circle bg-light-primary d-flex align-items-center justify-content-center mr-3"
                                        style="width: 48px; height: 48px;">
                                        <i class="fas fa-envelope text-primary fa-lg"></i>
                                    </div>
                                    <div class="text-left">
                                        <strong>Email</strong><br>
                                        <small class="text-muted">{{ $maskedEmail }}</small>
                                    </div>
                                </div>
                            </label>
                            <label for="smsOption"
                                class="form-check mb-3 p-3 border rounded d-flex align-items-center hover-shadow w-100"
                                style="cursor: pointer;">
                                <input class="form-check-input mt-0 mr-3" type="radio" name="method" id="smsOption"
                                    value="sms">
                                <div class="d-flex align-items-center">
                                    <div class="rounded-circle bg-light-success d-flex align-items-center justify-content-center mr-3"
                                        style="width: 48px; height: 48px;">
                                        <i class="fas fa-sms text-success fa-lg"></i>
                                    </div>
                                    <div class="text-left">
                                        <strong>SMS Text Message</strong><br>
                                        <small class="text-muted">{{ $formattedMobile }}</small>
                                    </div>
                                </div>
                            </label>
                            <label for="wpOption"
                                class="form-check mb-3 p-3 border rounded d-flex align-items-center hover-shadow w-100"
                                style="cursor: pointer;">
                                <input class="form-check-input mt-0" type="radio" name="method" id="wpOption"
                                    value="whatsapp">
                                <div class="d-flex align-items-center">
                                    <div class="rounded-circle bg-light-success d-flex align-items-center justify-content-center mr-3"
                                        style="width: 48px; height: 48px;">
                                        <i class="fab fa-whatsapp text-success fa-lg"></i>
                                    </div>
                                    <div class="text-left">
                                        <strong>Whatsapp</strong><br>
                                        <small class="text-muted">{{ $formattedMobile }}</small>
                                    </div>
                                </div>
                            </label>
                            <button type="submit" class="btn btn-primary btn-block mt-3">Submit</button>
                            <div class="mt-4">
                                <a href="{{ route('user.login') }}" class="text-muted small">
                                    <i class="fas fa-arrow-left"></i> Back to Login
                                </a>
                            </div>
                        </form>
                    </div>
                    <div class="card-body text-center p-5" id="otp-step" style="display: none;">
                        <form method="POST" id="verifyOtpForm" action="{{ route('user.google.2fa.verify') }}">
                            @csrf
                            <h3 class="mb-3">Enter Verification Code</h3>
                            <p class="text-muted small mb-4">We've sent a code to your selected method. Please enter it
                                below.</p>
                            <div class="form-group text-left">
                                <label for="code">Code</label>
                                <input type="text" name="code" id="code" class="form-control"
                                    placeholder="Enter the 6-digit code" required>
                            <span class="text-danger" id="code_error"></span>
                            </div>
                            <button type="submit" class="btn btn-primary btn-block mt-3">Verify</button>
                            <div class="mt-4">
                                <a href="{{ route('user.login') }}" class="text-muted small">
                                    <i class="fas fa-arrow-left"></i> Back to Login
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="{{ asset('assets/plugins/jquery/jquery.min.js') }}"></script>
    <script src="{{ asset('assets/plugins/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('assets/plugins/ionicons/ionicons.js') }}"></script>
    <script src="{{ asset('assets/plugins/rating/jquery.rating-stars.js') }}"></script>
    <script src="{{ asset('assets/js/custom.js') }}"></script>
    <script src="{{ asset('assets/Libraries/sweetalert2@11.js') }}"></script>
    <script type="text/javascript"></script>
    <script>
        $('#selectMethodForm').on('submit', function(e) {
            e.preventDefault();

            let form = $(this);
            let submitBtn = form.find('button[type="submit"]');
            let token = form.find('input[name="_token"]').val();
            let method = form.find('input[name="method"]:checked').val();

            submitBtn.prop('disabled', true).html('Sending...');
            $('.form_proccessing').html('Please wait...');

            $.ajax({
                url: "{{ route('user.2fa.code.send') }}",
                type: "POST",
                data: {
                    _token: token,
                    method: method
                },
                success: function(response) {
                    $('.form_proccessing').html('');
                    submitBtn.prop('disabled', false).html('Submit');
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'success',
                        title: 'Verification code sent!',
                        showConfirmButton: false,
                        timer: 3000,
                        timerProgressBar: true
                    });
                    $('#method-step').hide();
                    $('#otp-step').show();
                },
                error: function(xhr) {
                    $('.form_proccessing').html('');
                    submitBtn.prop('disabled', false).html('Submit');

                    let res = xhr.responseJSON;

                    if (res.errors) {
                        $.each(res.errors, function(field, msgArray) {
                            $('span.' + field + '_error').text(msgArray[0]).show().delay(5000)
                                .fadeOut();
                        });
                    } else {
                        Swal.fire({
                            toast: true,
                            position: 'top-end',
                            icon: 'error',
                            title: res.message || "Something went wrong.",
                            showConfirmButton: false,
                            timer: 3000,
                            timerProgressBar: true
                        });
                    }
                }
            });
            return false;
        });

        $('#verifyOtpForm').on('submit', function(e) {
            e.preventDefault();

            let form = $(this);
            let submitBtn = form.find('button[type="submit"]');
            let token = form.find('input[name="_token"]').val();
            let code = form.find('input[name="code"]').val();

            submitBtn.prop('disabled', true).html('Verifying...');
            $('.form_proccessing').html('Please wait...');

            $.ajax({
                url: "{{ route('user.2fa.verify') }}",
                type: "POST",
                data: {
                    _token: token,
                    code: code
                },
                success: function(response) {
                    $('.form_proccessing').html('');
                    submitBtn.prop('disabled', false).html('Verify');

                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'success',
                        title: response.message,
                        showConfirmButton: false,
                        timer: 3000,
                        timerProgressBar: true
                    });

                    setTimeout(() => {
                        window.location.href = response.redirect_url;
                    }, 2000);
                },
                error: function(xhr) {
                    $('.form_proccessing').html('');
                    submitBtn.prop('disabled', false).html('Verify');

                    let res = xhr.responseJSON;

                    if (res.errors) {
                        $.each(res.errors, function(field, msgArray) {
                            $('#' + field + '_error').text(msgArray[0]).show().delay(5000)
                                .fadeOut();
                        });
                    } else {
                        Swal.fire({
                            toast: true,
                            position: 'top-end',
                            icon: 'error',
                            title: res.message || "Invalid or expired code.",
                            showConfirmButton: false,
                            timer: 3000,
                            timerProgressBar: true
                        });
                    }
                }
            });

            return false;
        });
    </script>

</body>

</html>
