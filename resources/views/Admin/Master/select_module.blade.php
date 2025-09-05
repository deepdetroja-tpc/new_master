<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta content="width=device-width, initial-scale=1, shrink-to-fit=no" name="viewport">
    <meta name="description" content="Simple Bank">
    <meta name="author" content="mj">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Module</title>
    <link href="{{ asset('assets/css/style.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/css/custom-style.css') }}" rel="stylesheet">
</head>

<body class="main-body">
    @php
        $chunked = array_chunk($allModules, 3, true);
    @endphp
    <div class="page main-signin-wrapper">
        <div class="row justify-content-center">
            <div class="col-lg-7">
                <div class="card custom-card">
                    <div class="card-body">
                        <h4 class="text-center mb-4">Select Modules</h4>
                        <div class="message"></div>
                        <form action="{{ route('save.module') }}" method="POST" class="ajax-form-submit">
                            @csrf
                            <div class="form-group mb-4">
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="checkbox" id="select_all">
                                    <label class="form-check-label" for="select_all">Select All</label>
                                </div>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="checkbox" id="deselect_all">
                                    <label class="form-check-label" for="deselect_all">Deselect All</label>
                                </div>
                            </div>
                            <div class="row">
                                @foreach ($allModules as $key => $label)
                                    <div class="col-md-4 mb-3">
                                        <div class="form-check text-left">
                                            <input class="form-check-input module-checkbox" type="checkbox"
                                                name="modules[]" value="{{ $key }}"
                                                id="module_{{ $key }}"
                                                {{ in_array($key, $enabled) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="module_{{ $key }}">
                                                {{ $label }}
                                            </label>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                            <div class="text-center mt-4">
                                <button type="submit" class="btn btn-primary" id="save_data">Save Modules</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
<script src="{{ asset('assets/plugins/jquery/jquery.min.js') }}"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const selectAll = document.getElementById('select_all');
        const deselectAll = document.getElementById('deselect_all');
        const checkboxes = document.querySelectorAll('input[name="modules[]"]');

        selectAll.addEventListener('change', function() {
            if (this.checked) {
                checkboxes.forEach(cb => cb.checked = true);
                deselectAll.checked = false;
            }
        });

        deselectAll.addEventListener('change', function() {
            if (this.checked) {
                checkboxes.forEach(cb => cb.checked = false);
                selectAll.checked = false;
            }
        });

        checkboxes.forEach(cb => {
            cb.addEventListener('change', () => {
                if (!cb.checked) selectAll.checked = false;
                else if (!deselectAll.checked) {}
            });
        });
    });

    // $(document).ready(function() {
    //     $('.ajax-form-submit').on('submit', function(e) {
    //         e.preventDefault();
    //         $('#save_data').prop('disabled', true);
    //         $('.error-msg').html('');
    //         let form = $(this);
    //         let formData = form.serialize();
    //         $.ajax({
    //             type: "POST",
    //             url: form.attr('action'),
    //             data: formData,
    //             headers: {
    //                 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
    //             },
    //             success: function(response) {
    //                 if (response.st === 'success' && response.redirect_url) {
    //                     window.location.href = response.redirect_url;
    //                 } else {
    //                     alert(response.message || 'Unknown response');
    //                 }
    //             },
    //             error: function(xhr) {
    //                 $('#save_data').prop('disabled', false);
    //                 alert('An error occurred. Please try again.');
    //                 console.log(xhr.responseText);
    //             }
    //         });
    //     });
    // });
</script>

</html>
