<!DOCTYPE html>
<html lang="en" dir="ltr" data-startbar="dark" data-bs-theme="light">

<head>
    <meta charset="utf-8" />
    <title>Set Password</title>
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta content="Premium Multipurpose Admin & Dashboard Template" name="description" />
    <meta content="" name="author" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="{{ asset('assets/css/style.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/css/custom-style.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/css/skins.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/css/dark-style.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/css/custom-dark-style.css') }}" rel="stylesheet">
</head>

<body>
    <div class="container-xxl">
        <div class="row vh-100 d-flex justify-content-center">
            <div class="col-12 align-self-center">
                <div class="card-body">
                    <div class="row">
                        <div class="col-lg-4 mx-auto">
                            <div id="alert-container"></div>
                            <div class="text-danger mb-3" id="token_error"></div>
                            <div class="card">
                                <div class="card-body p-0 bg-black">
                                    <div class="text-center p-3">
                                        <h4 class="mt-3 mb-1 fw-semibold fs-18">Create Password</h4>
                                        <p class="text-muted fw-medium mb-0">Please create a new password to secure your
                                            account</p>
                                    </div>
                                </div>
                                <div class="card-body pt-0">
                                    <form id="passwordForm">
                                        @csrf
                                        <input type="hidden" name="token" value="{{ $token }}">
                                        {{-- <input type="hidden" name="email" value="{{ $email ?? '' }}"> --}}
                                        <div class="form-group my-3">
                                            <label class="form-label" for="userpassword">Password <span
                                                    class="text-danger">*</span></label>
                                            <div class="input-group">
                                                <input type="password" class="form-control" name="password"
                                                    id="userpassword" placeholder="Enter password">
                                                <span class="input-group-text"
                                                    onclick="togglePassword('userpassword', this)"
                                                    style="cursor: pointer;">
                                                    <i class="fa-solid fa-eye"></i>
                                                </span>
                                            </div>
                                            <div class="text-danger small" id="password_error"></div>
                                        </div>
                                        <div class="form-group mb-2">
                                            <label class="form-label" for="password_confirmation">Confirm
                                                Password <span class="text-danger">*</span></label>
                                            <div class="input-group">
                                                <input type="password" class="form-control" name="password_confirmation"
                                                    id="password_confirmation" placeholder="Enter confirm password">
                                                <span class="input-group-text"
                                                    onclick="togglePassword('password_confirmation', this)"
                                                    style="cursor: pointer;">
                                                    <i class="fa-solid fa-eye"></i>
                                                </span>
                                            </div>
                                            <div class="text-danger small" id="password_confirmation_error"></div>
                                        </div>
                                        <div class="form-group mb-0 row">
                                            <div class="col-12">
                                                <div class="d-grid mt-3">
                                                    <button class="btn btn-primary" id="submitBtn"
                                                        type="submit">Submit</button>
                                                </div>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
    <script>
        $('#passwordForm').on('submit', function(e) {
            e.preventDefault();
            $(".text-danger").text("");
            $("#token_error").html('');

            let formData = $(this).serialize();
            let submitBtn = $('#submitBtn');
            submitBtn.prop('disabled', true).html(
                '<span class="spinner-border spinner-border-sm"></span> Please wait...');

            $.ajax({
                type: "POST",
                url: "{{ route('password.set') }}",
                data: formData,
                dataType: "json",
                success: function(response) {
                    if (response.status) {
                        $("#token_error").html(
                            `<div class="alert alert-success">${response.message}</div>`);
                        $('#passwordForm')[0].reset();
                        setTimeout(function() {
                            window.location.href = "{{ route('user.login') }}";
                        }, 1000);
                    } else {
                        $("#token_error").html(
                            `<div class="alert alert-danger">${response.message}</div>`);
                    }
                },
                error: function(response) {
                    if (response.status === 422 && response.responseJSON.errors) {
                        let errors = response.responseJSON.errors;
                        $.each(errors, function(key, value) {
                            $("#" + key + "_error").text(value[0]);
                        });
                    } else if (response.responseJSON && response.responseJSON.message) {
                        $("#token_error").html(
                            `<div class="alert alert-danger">${response.responseJSON.message}</div>`
                        );
                    } else {
                        $("#token_error").html(
                            `<div class="alert alert-danger">An unexpected error occurred.</div>`);
                    }
                },
                complete: function() {
                    submitBtn.prop('disabled', false).html('Submit');
                }
            });
        });

        function togglePassword(fieldId, iconWrapper) {
            const input = document.getElementById(fieldId);
            const icon = iconWrapper.querySelector('i');
            if (input.type === "password") {
                input.type = "text";
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                input.type = "password";
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }
    </script>
</body>

</html>
