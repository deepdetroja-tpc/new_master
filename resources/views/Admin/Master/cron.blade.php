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
                    <div>
                        <span class="float-left tx-danger error_text sourceFilter_error" style="display:none;">Please select at least one template (Image or Text).</span>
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
                            <div class="mt-2 saved-image-wrapper">
                                <img class="saved-cron-image" src="{{ asset('assets/upload/cron_images/' . $cronSetting->image) }}"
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
                            <span class="float-left tx-danger error_text text_error"></span>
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
{{-- Broadcast trigger moved to Submit button. Previously there was a separate "Yes" button here; removed. --}}
@endif
{{-- Hidden helpers for JS to avoid Blade directive injection issues --}}
<input type="hidden" id="broadcastRoute" value="{{ route('broadcast.image') }}">
<input type="hidden" id="csrfToken" value="{{ csrf_token() }}">
<input type="hidden" id="savedImageExists" value="{{ ($cronSetting && $cronSetting->image) ? '1' : '0' }}">
<input type="hidden" id="savedTextExists" value="{{ ($cronSetting && $cronSetting->text) ? '1' : '0' }}">
@endsection
@section('scripts')
<script>
    var savedImageExists = $('#savedImageExists').val() === '1';
    var savedTextExists = $('#savedTextExists').val() === '1';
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
        e.preventDefault();
        var form = $(this);
        var aurl = form.attr('action');
        var btn = $('#store_data');

        var selectedTemplate = $('input[name="sourceFilter"]:checked').val();
        if (!selectedTemplate) {
            $('span.sourceFilter_error').text('Please select Image or Text template.').show().delay(5000).fadeOut();
            return false;
        }

        var hasNewFile = $('#image').val() && $('#image')[0].files && $('#image')[0].files.length > 0;
        var textVal = $('#text').val() ? $('#text').val().trim() : '';

        if (selectedTemplate === 'image') {
            if (!savedImageExists && !hasNewFile) {
                $('span.image_error').text('Please select an image file to upload or choose Text template.').show().delay(5000).fadeOut();
                return false;
            }
        }

        if (selectedTemplate === 'text') {
            if (!textVal) {
                $('span.text_error').text('Please provide broadcast text.').show().delay(5000).fadeOut();
                $('#text').focus();
                return false;
            }
        }

        Swal.fire({
            title: 'Send Broadcast',
            text: 'Are you sure you want to save and send this broadcast?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Yes',
            cancelButtonText: 'No'
        }).then(function(result) {
            if (!result.isConfirmed) return;

            btn.prop('disabled', true);
            $('.form_proccessing_text').html('Please wait...');

            var doBroadcast = function(templateType) {
                $.ajax({
                    url: $('#broadcastRoute').val(),
                    method: 'POST',
                    data: {
                        _token: $('#csrfToken').val(),
                        template_type: templateType || selectedTemplate
                    },
                    success: function(data) {
                        $('.form_proccessing_text').html('');
                        btn.prop('disabled', false);
                        if (data.success) {
                            Swal.fire('Success!', data.message, 'success').then(function() {
                                window.location.reload();
                            });
                        } else {
                            Swal.fire('Error!', data.message || 'An error occurred while broadcasting', 'error');
                        }
                    },
                    error: function(xhr) {
                        $('.form_proccessing_text').html('');
                        btn.prop('disabled', false);
                        console.error('Broadcast error:', xhr.responseText);
                        Swal.fire('Error!', 'Broadcast request failed', 'error');
                    }
                });
            };

            if (selectedTemplate === 'image' && hasNewFile) {
                if (selectedTemplate === 'image' && !hasNewFile && !savedImageExists) {
                    $('.form_proccessing_text').html('');
                    btn.prop('disabled', false);
                    $('span.image_error').text('Please select an image file to upload or choose Text template.').show().delay(5000).fadeOut();
                    return;
                }

                var formdata = new FormData(form[0]);
                $.ajax({
                    type: 'POST',
                    url: aurl,
                    cache: false,
                    contentType: false,
                    processData: false,
                    data: formdata,
                    success: function(response) {
                        if (response.st === 'success') {
                            doBroadcast('image');
                        } else {
                            $('.form_proccessing_text').html('');
                            btn.prop('disabled', false);
                            $('.modal-footer').css('margin-top', '20px');
                            $.each(response.error || {}, function(prefix, val) {
                                $('span.' + prefix + '_error').text(val).show().delay(5000).fadeOut();
                            });
                        }
                    },
                    error: function(xhr) {
                        $('.form_proccessing_text').html('');
                        btn.prop('disabled', false);
                        Swal.fire('Error!', 'Save request failed', 'error');
                    }
                });
            } else if (selectedTemplate === 'text') {
                var textVal = $('#text').val().trim();
                if (!textVal && !savedTextExists) {
                    $('.form_proccessing_text').html('');
                    btn.prop('disabled', false);
                    $('span.text_error').text('Please provide broadcast text or select Image template.').show().delay(5000).fadeOut();
                    $('#text').focus();
                    return;
                }

                if (textVal) {
                    var formdata = new FormData(form[0]);
                    $.ajax({
                        type: 'POST',
                        url: aurl,
                        cache: false,
                        contentType: false,
                        processData: false,
                        data: formdata,
                        success: function(response) {
                            if (response.st === 'success') {
                                doBroadcast('text');
                            } else {
                                $('.form_proccessing_text').html('');
                                btn.prop('disabled', false);
                                $.each(response.error || {}, function(prefix, val) {
                                    $('span.' + prefix + '_error').text(val).show().delay(5000).fadeOut();
                                });
                            }
                        },
                        error: function(xhr) {
                            $('.form_proccessing_text').html('');
                            btn.prop('disabled', false);
                            Swal.fire('Error!', 'Save request failed', 'error');
                        }
                    });
                } else {
                    doBroadcast('text');
                }
            } else {
                doBroadcast(selectedTemplate || 'image');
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
                    // console.log("Cron status updated:", response.message);
                },
                error: function(xhr) {
                    console.error("Error updating cron status.");
                }
            });
        });
    });



    $(document).ready(function() {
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

    $(document).on('change', '#image', function(e) {
        var input = this;
        if (input.files && input.files[0]) {
            var reader = new FileReader();
            reader.onload = function(e) {
                var savedImg = $('#imageFieldWrapper img.saved-cron-image');
                if (savedImg.length) {
                    savedImg.attr('src', e.target.result);
                    $('#imageFieldWrapper img').not('.saved-cron-image').remove();
                } else {
                    $('#imageFieldWrapper .preview-cron-image').remove();
                    $('#imageFieldWrapper').append('<div class="mt-2"><img class="preview-cron-image" src="' + e.target.result + '" alt="Cron Image" width="250"></div>');
                }
                savedImageExists = true;
                $('#savedImageExists').val('1');
            }
            reader.readAsDataURL(input.files[0]);
        }
    });

    $('input[name="sourceFilter"]').on('change', function() {
        $('.enableBToggle').removeClass('active');
        $(this).closest('.enableBToggle').addClass('active');
        let selectedPlatform = $('input[name="sourceFilter"]:checked').val();
        if (selectedPlatform) {
            $('span.sourceFilter_error').hide();
        }
    });
</script>
@endsection