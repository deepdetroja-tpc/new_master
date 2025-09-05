<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta content="width=device-width, initial-scale=1, shrink-to-fit=no" name="viewport">
    <meta name="description" content="Simple Bank">
    <meta name="author" content="mj">
    <title>Login</title>
    <link href="{{ asset('assets/css/style.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/css/custom-style.css') }}" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

</head>

<body>
    <div id="global-loader">
        <img src="{{ asset('assets/img/loader.svg') }}" class="loader-img" alt="Loader">
    </div>
    <section class="vh-100">
        <div class="container py-5 h-100">
            <div class="row d-flex justify-content-center align-items-center h-100">
                <div class="col-12 col-md-8 col-lg-6 col-xl-5">
                    <div class="card shadow-2-strong" style="border-radius: 1rem;">
                        <form action="{{ route('user.post.login') }}" method="POST" id="loginForm">
                            @csrf
                            @if (Session::has('success'))
                                <div class="alert alert-success">{{ Session::get('success') }}</div>
                            @endif
                            @if (Session::has('fail'))
                                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                    {{ Session::get('fail') }}
                                </div>
                            @endif
                            <div class="card-body p-5 ">
                                <h3 class="mb-3 text-center">Sign in</h3>
                                <h6 class="text-center mb-4" style="font-weight:400">Enter your credentials to access
                                    your
                                    account</h6>
                                <div class="mb-4">
                                    <label for="typeEmailX-2" class="form-label fw-semibold">Email</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-white border-end-0">
                                            <i class="fas fa-envelope text-muted"></i>
                                        </span>
                                        <input type="email" id="typeEmailX-2" name="email"
                                            class="form-control border-start-0" placeholder="Enter your email" />
                                    </div>
                                    <span id="email_error" class="text-danger"></span>
                                </div>
                                <div class="mb-4">
                                    <label for="typePasswordX-2" class="form-label fw-semibold">Password</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-white border-end-0">
                                            <i class="fas fa-lock text-muted"></i>
                                        </span>
                                        <input type="password" id="typePasswordX-2" name="password"
                                            class="form-control border-start-0" placeholder="Enter your password" />
                                        <span class="input-group-text bg-white border-start-0" id="toggle-password"
                                            style="cursor: pointer;">
                                            <i class="fas fa-eye-slash text-muted"></i>
                                        </span>
                                    </div>
                                    <span id="password_error" class="text-danger"></span>
                                </div>
                                <button data-mdb-button-init data-mdb-ripple-init
                                    class="btn btn-primary btn-lg btn-block" type="submit">Login</button>
                                <h6 class="text-center pt-3" style="font-weight:400">Forgot your password?</h6>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <script src="{{ asset('assets/plugins/jquery/jquery.min.js') }}"></script>
    <script src="{{ asset('assets/plugins/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('assets/plugins/ionicons/ionicons.js') }}"></script>
    <script src="{{ asset('assets/plugins/rating/jquery.rating-stars.js') }}"></script>
    <script src="{{ asset('assets/js/custom.js') }}"></script>
    <script src="{{ asset('assets/Libraries/sweetalert2@11.js') }}"></script>
    <script>
        const togglePassword = document.querySelector("#toggle-password");
        const passwordInput = document.querySelector("#typePasswordX-2");

        togglePassword.addEventListener("click", function() {
            const type = passwordInput.type === "password" ? "text" : "password";
            passwordInput.type = type;

            this.querySelector("i").classList.toggle("fa-eye-slash");
            this.querySelector("i").classList.toggle("fa-eye");
        });


        $(document).ready(function() {
            $('#loginForm').on('submit', function(e) {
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
                            window.location.href = response.redirect_url;
                        }
                    },
                    error: function(xhr) {
                        $('#email_error').text('');
                        $('#password_error').text('');
                        submitBtn.prop('disabled', false).text('Login');
                        let res = xhr.responseJSON;
                        if (res.status === 'fail') {
                            Swal.fire({
                                toast: true,
                                position: 'top-end',
                                icon: 'error',
                                title: res.message,
                                showConfirmButton: false,
                                timer: 3000,
                                timerProgressBar: true
                            });
                        }
                        if (res.errors) {
                            $.each(res.errors, function(field, msgArray) {
                                $('#' + field + '_error').text(msgArray[0]).show()
                                    .delay(5000).fadeOut();
                            });
                        }
                    }
                });

                return false;
            });
        });
    </script>
</body>

</html>
