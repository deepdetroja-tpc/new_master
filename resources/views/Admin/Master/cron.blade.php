@extends('Admin.template')
@section('main-section')
    <style>
        .modal-dialog {
            margin: 0px !important;
            max-width: 100% !important;
        }

        .platform-label {
            font-weight: bold;
            display: block;
            margin-bottom: 10px;
        }

        .platform-box {
            flex: 1;
            text-align: center;
            padding: 10px 0;
            /* background-color: #f1f1f1; */
            border-radius: 10px;
            cursor: pointer;
            border: 2px solid transparent;
            transition: all 0.3s ease;
            border: 2px solid #ccc;
            padding: 10px;
            width: 5%;
        }

        .platform-box input[type="radio"] {
            display: none;
        }

        .platform-box:hover {
            background-color: #e0e0e0;
        }

        .platform-box.active,
        .platform-box input[type="radio"]:checked+label,
        .platform-box input[type="radio"]:checked~span {
            background-color: #007bff;
            color: white;
            border-color: #007bff;
        }
    </style>
    <div class="page-header">
        <div>
            <h2 class="main-content-title tx-24 mg-b-5">Cron</h2>
            <ol class="breadcrumb">
                <li class="breadcrumb-item">Master</li>
                <li class="breadcrumb-item active" aria-current="page">Cron Setting</li>
            </ol>
        </div>
    </div>
    <div class="alert alert-danger" role="alert">
        <strong>Important: From here you can set cron default setting.</strong>
    </div>
    <div id="add_transaction_modal" class="">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="exampleModalLabel">Daily Balance Cron job Settings</h5>
                </div>
                <div id="cronEnable">
                    <div class="platform-radio-wrapper mt-4" style="margin-left: 10px">
                        <h5>Enable cron:</h5>
                        <div class="platform-box-group mt-3">
                            <label
                                class="enableBtn platform-box {{ ($cronSetting->cron_enabled ?? 0) == 1 ? 'active' : '' }}">
                                <input type="radio" name="enableBtn" value="1"
                                    {{ ($cronSetting->cron_enabled ?? 0) == 1 ? 'checked' : '' }}> Enable
                            </label>
                            <label
                                class="enableBtn platform-box {{ ($cronSetting->cron_enabled ?? 0) == 0 ? 'active' : '' }}">
                                <input type="radio" name="enableBtn" value="0"
                                    {{ ($cronSetting->cron_enabled ?? 0) == 0 ? 'checked' : '' }}> Disable
                            </label>
                        </div>
                    </div>
                </div>
                <form action="{{ route('submit_cron_data') }}" class="ajax-form-submit" id="cform" method="post">
                    @csrf
                    <div class="modal-body row">
                        <div class="col-lg-4">
                            <div class="form-group">
                                <label class="d-flex" for="cron_balance_time">Cron Balance Time :-</label>
                                <input type="text" class="form-control" id="cron_balance_time" name="cron_balance_time"
                                    pattern="^([01]\d|2[0-3]):[0-5]\d$"
                                    placeholder="Enter time in 24-hour format (e.g., 14:00)"
                                    title="Please enter time in HH:MM format (24-hour)"
                                    value="{{ old('cron_balance_time', $cronSetting->cron_balance_time ?? '') }}">
                            </div>
                        </div>
                        <div class="col-lg-4">
                            <div class="form-group">
                                <label class="float-left" for="interval_time">Cron Interval Time(Second) :-</label>
                                <input type="number" class="form-control" id="interval_time" name="interval_time"
                                    value="{{ old('interval_time', $cronSetting->interval_time ?? '') }}" min="3"
                                    max="10">
                                <span class="float-left tx-danger error_text interval_time_error"></span>
                            </div>
                        </div>
                    </div>
                    <div class="form_proccessing tx-success"></div>
                    <div class="modal-footer" style="display: block">
                        {{-- <div id="confirmation-message" class="alert alert-warning text-center">
                            <p>Are you sure you want to add this settings?</p> --}}
                        <button type="submit" id="save_data" class="btn btn-primary">Submit</button>
                        {{-- <button type="button" class="btn btn-secondary" data-dismiss="modal"
                                id="confirm-no">No</button> --}}
                        {{-- </div> --}}
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div id="add_transaction_modal" class="mt-4">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="exampleModalLabel">Broadcast Settings</h5>
                </div>
                <div id="sourceFilterWrapper mt-5">
                    <div class="platform-radio-wrapper mt-4" style="margin-left: 10px">
                        <h5>Select Broadcasting template:</h5>
                        <div class="platform-box-group mt-3">
                            <label class="platform-box enableBToggle">
                                <input type="radio" name="sourceFilter" value="image"> Image
                            </label>
                            <label class="platform-box enableBToggle">
                                <input type="radio" name="sourceFilter" value="text"> Text
                            </label>
                        </div>
                    </div>
                </div>
                <form action="{{ route('submit_broadcast_data') }}" class="form-submit" method="post">
                    @csrf
                    <div class="modal-body row">
                        <div class="col-lg-4" id="imageFieldWrapper">
                            <div class="form-group">
                                <label class="float-left" for="image">Broadcasting Image :-</label>
                                <input type="file" class="form-control" id="image" name="image">
                                <span class="float-left tx-danger error_text image_error"></span>
                                @if ($cronSetting && $cronSetting->image)
                                    <div class="mt-2">
                                        <img src="{{ asset('assets/upload/cron_images/' . $cronSetting->image) }}"
                                            alt="Cron Image" width="250">
                                    </div>
                                @endif
                            </div>
                        </div>
                        <div class="col-lg-4" id="textFieldWrapper">
                            <div class="form-group">
                                <label class="d-flex" for="text">Broadcasting Text :-</label>
                                <input type="text" class="form-control" id="text" name="text"
                                    value="{{ old('text', $cronSetting->text ?? '') }}">
                            </div>
                        </div>
                    </div>
                    <div class="form_proccessing_text tx-success"></div>
                    <div class="modal-footer" style="display: block">
                        <button type="submit" id="store_data" class="btn btn-primary">Submit</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @if ($cronSetting && ($cronSetting->image || $cronSetting->text))
        {{-- <div id="sourceFilterWrapper mt-5">
            <div class="platform-radio-wrapper mt-4">
                <h5>Select Broadcasting template:</h5>
                <div class="platform-box-group mt-3">
                    <label class="platform-box">
                        <input type="radio" name="sourceFilter" value="image"> Image
                    </label>
                    <label class="platform-box">
                        <input type="radio" name="sourceFilter" value="text"> Text
                    </label>
                </div>
            </div>
        </div> --}}
        <div class="alert alert-danger mt-3" role="alert">
            <strong>Important: Click on "Yes" to send the uploaded image or text in the broadcast.</strong>
            &nbsp;&nbsp;<button type="submit" id="broadcast_image" class="btn btn-primary px-4">Yes</button>
        </div>
    @endif
@endsection
@section('scripts')
    <script>
        $('.ajax-form-submit').on('submit', function(e) {
            $('#save_data').prop('disabled', true);
            $('.form_proccessing').html('Please wait...');
            e.preventDefault();
            var aurl = $(this).attr('action');
            var form = $(this);
            var formdata = false;
            if (window.FormData) {
                formdata = new FormData(form[0]);
            }
            $.ajax({
                type: "POST",
                url: aurl,
                cache: false,
                contentType: false,
                processData: false,
                data: formdata ? formdata : form.serialize(),
                success: function(response) {
                    if (response.st === 'success') {
                        $('.form_proccessing').html('');
                        $('#save_data').prop('disabled', false);
                        Swal.fire("Success!", response.msg, "success");
                        window.location.reload();
                    } else {
                        $('.form_proccessing').html('');
                        $('#save_data').prop('disabled', false);
                        $('.modal-footer').css('margin-top', '20px');
                        $.each(response.error, function(prefix, val) {
                            $('span.' + prefix + '_error').text(val).show().delay(5000)
                                .fadeOut();
                        });
                        setTimeout(function() {
                            $('.modal-footer').css('margin-top', '');
                            $.each(response.errors, function(prefix, val) {
                                $('span.' + prefix + '_error').fadeOut();
                            });
                        }, 5000);
                    }
                },
                error: function() {
                    $('#save_data').prop('disabled', false);
                    alert('Error');
                }
            });
            return false;
        });

        $('.form-submit').on('submit', function(e) {
            $('#store_data').prop('disabled', true);
            $('.form_proccessing_text').html('Please wait...');
            e.preventDefault();
            var aurl = $(this).attr('action');
            var form = $(this);
            var formdata = false;
            if (window.FormData) {
                formdata = new FormData(form[0]);
            }
            $.ajax({
                type: "POST",
                url: aurl,
                cache: false,
                contentType: false,
                processData: false,
                data: formdata ? formdata : form.serialize(),
                success: function(response) {
                    if (response.st === 'success') {
                        $('.form_proccessing_text').html('');
                        $('#store_data').prop('disabled', false);
                        Swal.fire("Success!", response.msg, "success");
                        window.location.reload();
                    } else {
                        $('.form_proccessing_text').html('');
                        $('#store_data').prop('disabled', false);
                        $('.modal-footer').css('margin-top', '20px');
                        $.each(response.error, function(prefix, val) {
                            $('span.' + prefix + '_error').text(val).show().delay(5000)
                                .fadeOut();
                        });
                        setTimeout(function() {
                            $('.modal-footer').css('margin-top', '');
                            $.each(response.errors, function(prefix, val) {
                                $('span.' + prefix + '_error').fadeOut();
                            });
                        }, 5000);
                    }
                },
                error: function() {
                    $('#store_data').prop('disabled', false);
                    alert('Error');
                }
            });
            return false;
        });

        $(document).ready(function() {
            let selectedVal = $('input[name="enableBtn"]:checked').val();
            if (selectedVal === "0") {
                $('#cform').hide();
            } else {
                $('#cform').show();
            }

            $(document).on('change', 'input[name="enableBtn"]', function() {
                let value = $(this).val();
                $('input[name="enableBtn"]').each(function() {
                    $(this).closest('.enableBtn').removeClass('active');
                });
                $(this).closest('.enableBtn').addClass('active');

                if (value === "1") {
                    $('#cform').show();
                } else {
                    $('#cform').hide();
                }

                $.ajax({
                    url: "{{ route('update_cron_status') }}",
                    method: "POST",
                    data: {
                        _token: "{{ csrf_token() }}",
                        cron_enabled: value
                    },
                    success: function(response) {
                        console.log("Cron status updated:", response.message);
                    },
                    error: function(xhr) {
                        console.error("Error updating cron status.");
                    }
                });
            });
        });



        $(document).ready(function() {
            $('#broadcast_image').on('click', function() {
                var btn = $(this);
                var selectedTemplate = $('input[name="sourceFilter"]:checked').val();

                $('#templateError').remove();
                if (!selectedTemplate) {
                    $('<div id="templateError" class="text-danger mt-2">Please select a template type (Image or Text) before proceeding.</div>')
                        .insertAfter('.platform-box-group');

                    setTimeout(function() {
                        $('#templateError').fadeOut(300, function() {
                            $(this).remove();
                        });
                    }, 3000);

                    return;
                }

                btn.prop('disabled', true);
                btn.text('Sending...');

                $.ajax({
                    url: '{{ route('broadcast.image') }}',
                    method: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        template_type: selectedTemplate
                    },
                    // success: function(data) {
                    //     if (data.success) {
                    //         btn.prop('disabled', false);
                    //         btn.text('Yes');
                    //         Swal.fire("Success!", data.message, "success");
                    //     } else {
                    //         alert('An error occurred!');
                    //         btn.prop('disabled', false);
                    //         btn.text('Yes');
                    //     }
                    // },
                    // error: function(xhr, status, error) {
                    //     console.error('Error:', error);
                    //     alert('An error occurred!');
                    //     btn.prop('disabled', false);
                    //     btn.text('Yes');
                    // }
                    success: function(data) {
                        btn.prop('disabled', false);
                        btn.text('Yes');

                        if (data.success) {
                            Swal.fire("Success!", data.message, "success");
                        } else {
                            Swal.fire("Error!", data.message || "An error occurred!", "error");
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error('XHR Error:', xhr.responseText);
                        btn.prop('disabled', false);
                        btn.text('Yes');

                        let message = "Something went wrong!";
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            message = xhr.responseJSON.message;
                        }
                        Swal.fire("Error!", message, "error");
                    }
                });
            });

            $('input[name="sourceFilter"]').on('change', function() {
                const selected = $(this).val();
                if (selected === 'image') {
                    $('#imageFieldWrapper').show();
                    $('#textFieldWrapper').hide();
                } else if (selected === 'text') {
                    $('#imageFieldWrapper').hide();
                    $('#textFieldWrapper').show();
                }
            });
        });

        $('input[name="sourceFilter"]').on('change', function() {
            $('.enableBToggle').removeClass('active');
            $(this).closest('.enableBToggle').addClass('active');
            let selectedPlatform = $('input[name="sourceFilter"]:checked').val();
        });
    </script>
@endsection
