@extends('Admin.template')
@section('main-section')
    <style>
        #updateLogModalBody::-webkit-scrollbar {
            width: 8px;
        }

        #updateLogModalBody::-webkit-scrollbar-track {
            background: #f1f1f1;
        }

        #updateLogModalBody::-webkit-scrollbar-thumb {
            background: #888;
            border-radius: 4px;
        }

        #updateLogModalBody::-webkit-scrollbar-thumb:hover {
            background: #555;
        }

        /* Firefox support */
        #updateLogModalBody {
            scrollbar-width: auto;
            scrollbar-color: #888 #f1f1f1;
        }
    </style>
    <div class="page-header">
        <div>
            <h2 class="main-content-title tx-24 mg-b-5">Party</h2>
            <ol class="breadcrumb">
                <li class="breadcrumb-item">Master</li>
                <li class="breadcrumb-item active" aria-current="page">Party List</li>
            </ol>
        </div>
        <div class="btn btn-list">
            <button type="button" class="btn btn-outline-primary rounded" id="group_toggler" data-toggle="modal"
                data-target="#add_group_modal">
                Add Group
            </button>
            <div id="add_group_modal" class="modal fade" role="dialog" aria-labelledby="exampleModalLabel"
                aria-hidden="true">
                <div class="modal-dialog" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="exampleModalLabel">Add Group</h5>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <form action="{{ url('add_group') }}" class="ajax-form-submit" id="group_form" method="post"
                            enctype="multipart/form-data">
                            @csrf
                            <input type="hidden" name="id" id="id" value="">
                            <div class="modal-body">
                                <div class="row" style="display: flex;justify-content: center;">
                                    <div class="col-12">
                                        <div class="">
                                            <div class="card-body">
                                                <div class="row">
                                                    <div class="col-lg-12">
                                                        <div class="form-group">
                                                            <label class="float-left" for="group_name">Group Name<span
                                                                    class="tx-danger">*</span></label>
                                                            <input type="text" class="form-control" id="group_name"
                                                                name="group_name" placeholder="Enter group name" required>
                                                            <span
                                                                class="float-left tx-danger error_text group_name_error"></span>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="error-msg tx-danger"></div>
                                        <div class="form_proccessing tx-success float-left"></div>
                                    </div>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button class="btn btn-primary" id="save_data" type="submit" value="Submit">Submit
                                </button>
                                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <button type="button" class="btn btn-outline-primary rounded" id="toggler" data-toggle="modal"
                data-target="#add_party_modal">
                Add Party
            </button>
            <div id="add_party_modal" class="modal fade" role="dialog" aria-labelledby="exampleModalLabel"
                aria-hidden="true">
                <div class="modal-dialog" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="exampleModalLabel">Add Party</h5>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <form action="{{ url('add_party') }}" class="ajax-form-submit" id="cform" method="post"
                            enctype="multipart/form-data">
                            @csrf
                            <input type="hidden" name="id" id="id" value="">
                            <div class="modal-body">
                                <div class="row" style="display: flex;justify-content: center;">
                                    <div class="col-12">
                                        <div class="">
                                            <div class="card-body">
                                                <div class="row">
                                                    <div class="col-lg-12">
                                                        <div class="form-group">
                                                            <label class="float-left" for="party_name">Party Name<span
                                                                    class="tx-danger">*</span></label>
                                                            <input type="text" class="form-control" id="party_name"
                                                                name="party_name" placeholder="Enter party name" required>
                                                            <span
                                                                class="float-left tx-danger error_text party_name_error"></span>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="row">
                                                    <div class="col-lg-12">
                                                        <div class="form-group">
                                                            <label class="float-left" for="party_details">Party
                                                                Details<span class="tx-danger">*</span></label>
                                                            <input type="text" class="form-control" id="party_details"
                                                                name="party_details" placeholder="Enter details" required>
                                                            <span
                                                                class="float-left tx-danger error_text party_details_error"></span>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="row">
                                                    <div class="col-lg-12">
                                                        <div class="form-group">
                                                            <label class="d-flex" for="group_id">Select Group</label>
                                                            <select class="form-control select2" name="group_id"
                                                                id="group_id">
                                                                <option value=""></option>
                                                            </select>
                                                            <span
                                                                class="float-left tx-danger error_text dr_party_error"></span>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="error-msg tx-danger"></div>
                                        <div class="form_proccessing tx-success float-left"></div>
                                    </div>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button class="btn btn-primary" id="save_data" type="submit" value="Submit">Submit
                                </button>
                                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-lg-12">
            <div class="card custom-card">
                <div class="card-header-divider">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table data-table table-striped table-hover table-fw-widget" id="table_list_data"
                                width="100%">
                                <thead>
                                    <tr>
                                        <th>Srn</th>
                                        <th>User</th>
                                        <th>Party Name</th>
                                        <th>AC Number</th>
                                        <th>Details</th>
                                        {{-- @if (config('services.messaging.telegram.enabled')) --}}
                                        <th>Chat ID</th>
                                        {{-- @endif --}}
                                        @if (config('services.messaging.whatsapp.enabled'))
                                            <th>Whatsapp Chat ID</th>
                                        @endif
                                        <th>Email</th>
                                        @if (config('services.messaging.whatsapp.enabled'))
                                            <th>Whatsapp No</th>
                                        @endif
                                            <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div id="viewModal" class="modal fade" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="exampleModalLabel">Add ChatId</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form action="{{ route('add.chatid') }}" class="ajax-form-submit" method="post">
                    @csrf
                    <div class="modal-body">
                        <input type="hidden" id="party_id" name="party_id">
                        <div class="row" style="display: flex;justify-content: center;">
                            <div class="col-12">
                                <div class="">
                                    <div class="card-body">
                                        <div class="row">
                                            <div class="col-lg-12">
                                                <div class="form-group">
                                                    <label class="float-left" for="chat_id">Add Chatid<span
                                                            class="tx-danger">*</span></label>
                                                    <input type="text" class="form-control" id="chat_id"
                                                        name="chat_id" placeholder="Enter chat id" required>
                                                    <span class="float-left tx-danger error_text chat_id_error"></span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="error-msg tx-danger"></div>
                                <div class="form_proccessing tx-success float-left"></div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button class="btn btn-primary" id="save_data" type="submit" value="Submit">Submit
                        </button>
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div id="whatsappModal" class="modal fade" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="exampleModalLabel">Add Whatsapp ChatId</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form action="{{ route('add.wp.chatid') }}" class="ajax-form-submit" method="post">
                    @csrf
                    <div class="modal-body">
                        <input type="hidden" id="whats_party_id" name="party_id">
                        <div class="row" style="display: flex;justify-content: center;">
                            <div class="col-12">
                                <div class="">
                                    <div class="card-body">
                                        <div class="row">
                                            <div class="col-lg-12">
                                                <div class="form-group">
                                                    <label class="float-left" for="whatsapp_chat_id">Add Whatsapp
                                                        Chatid<span class="tx-danger">*</span></label>
                                                    <input type="text" class="form-control" id="whatsapp_chat_id"
                                                        name="whatsapp_chat_id" placeholder="Enter whatsapp chat id"
                                                        required>
                                                    <span
                                                        class="float-left tx-danger error_text whatsapp_chat_id_error"></span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="error-msg tx-danger"></div>
                                <div class="form_proccessing tx-success float-left"></div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button class="btn btn-primary" id="save_data" type="submit" value="Submit">Submit
                        </button>
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div id="emailModal" class="modal fade" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="exampleModalLabel">Add Email</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form action="{{ route('add.email') }}" class="ajax-form-submit" method="post">
                    @csrf
                    <div class="modal-body">
                        <input type="hidden" id="email" name="party_id">
                        <div class="row" style="display: flex;justify-content: center;">
                            <div class="col-12">
                                <div class="">
                                    <div class="card-body">
                                        <div class="row">
                                            <div class="col-lg-12">
                                                <div class="form-group">
                                                    <label class="float-left" for="email">Add Email<span
                                                            class="tx-danger">*</span></label>
                                                    <input type="text" class="form-control" id="email"
                                                        name="email" placeholder="Enter party email" required>
                                                    <span class="float-left tx-danger error_text email_error"></span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="error-msg tx-danger"></div>
                                <div class="form_proccessing tx-success float-left"></div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button class="btn btn-primary" id="save_data" type="submit" value="Submit">Submit
                        </button>
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div id="wpnoModal" class="modal fade" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="exampleModalLabel">Add Whatsapp No</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form action="{{ route('add.wpno') }}" class="ajax-form-submit" method="post">
                    @csrf
                    <div class="modal-body">
                        <input type="hidden" id="whatsapp_no" name="party_id">
                        <div class="row" style="display: flex;justify-content: center;">
                            <div class="col-12">
                                <div class="">
                                    <div class="card-body">
                                        <div class="row">
                                            <div class="col-lg-12">
                                                <div class="form-group">
                                                    <label class="float-left" for="whatsapp_no">Add Whatsapp No<span
                                                            class="tx-danger">*</span></label>
                                                    <input type="text" class="form-control" id="whatsapp_no"
                                                        name="whatsapp_no" placeholder="Enter party whatsapp_no" required>
                                                    <span class="float-left tx-danger error_text whatsapp_no_error"></span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="error-msg tx-danger"></div>
                                <div class="form_proccessing tx-success float-left"></div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button class="btn btn-primary" id="save_data" type="submit" value="Submit">Submit
                        </button>
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <!-- Edit Party Modal -->
    <!-- Edit Party Modal -->
    <div id="editPartyModal" class="modal fade" role="dialog" aria-labelledby="editPartyModalLabel"
        aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editPartyModalLabel">Edit Party</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form action="{{ route('update.party') }}" class="edit-form-submit" method="post">
                    @csrf
                    <div class="modal-body">
                        <input type="hidden" id="edit_party_id" name="party_id">
                        <div class="row">
                            <div class="col-12">
                                <div class="form-group">
                                    <label for="edit_party_name">Party Name<span class="tx-danger">*</span></label>
                                    <input type="text" class="form-control" id="edit_party_name" name="party_name">
                                    <span class="tx-danger error_text edit_party_name_error"></span>
                                </div>
                                <div class="form-group">
                                    <label for="edit_details">Details<span class="tx-danger">*</span></label>
                                    <textarea class="form-control" id="edit_details" name="details" rows="3"></textarea>
                                    <span class="tx-danger error_text edit_details_error"></span>
                                </div>
                            </div>
                        </div>
                        <div class="edit-error-msg tx-danger"></div>
                        <div class="edit-form_proccessing tx-success"></div>
                    </div>
                    <div class="modal-footer">
                        <button class="btn btn-primary" id="update_party_btn" type="submit">Update</button>
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <!-- Update Log Modal -->
    <!-- Update Log Modal -->
    <div id="updateLogModal" class="modal fade" role="dialog">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Update History</h5>
                    <button type="button" class="close" data-dismiss="modal">
                        <span>&times;</span>
                    </button>
                </div>
                <div class="modal-body" id="updateLogModalBody">
                    <div id="updateLogContent"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
@endsection
@section('scripts')
    <script type="text/javascript">
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });

        $('#toggler').on('click', function() {
            $('#id').val('');
            document.getElementById("cform").reset();
            $('.modal-title').html('Add Party');
        });

        $('#group_toggler').on('click', function() {
            $('#id').val('');
            document.getElementById("group_form").reset();
            $('.modal-title').html('Add Group');
        });

        $(document).ready(function() {
            load_data();
        });

        function load_data(filter_data = '') {
            $('.data-table').DataTable({
                iDisplayLength: 25,
                processing: true,
                serverSide: true,
                ajax: {
                    data: {
                        data: filter_data,
                    }
                },
                order: [
                    [0, 'desc']
                ],
                columns: [{
                        data: 'srn',
                        name: 'srn'
                    },
                    {
                        data: 'user_name',
                        name: 'user_name'
                    },
                    {
                        data: 'party_name',
                        name: 'party_name'
                    },
                    {
                        data: 'ac_number',
                        name: 'ac_number'
                    },
                    {
                        data: 'details',
                        name: 'details'
                    },
                    {
                        data: 'chat_id',
                        name: 'chat_id'
                    },
                    @if (config('services.messaging.whatsapp.enabled'))
                        {
                            data: 'whatsapp_chat_id',
                            name: 'whatsapp_chat_id'
                        },
                    @endif {
                        data: 'email',
                        name: 'email'
                    },
                    @if (config('services.messaging.whatsapp.enabled'))
                        {
                            data: 'whatsapp_no',
                            name: 'whatsapp_no'
                        },
                    @endif {
                        data: 'action',
                        name: 'action',
                        orderable: false,
                        searchable: false
                    }
                ]
            });
        }

        $('.ajax-form-submit').on('submit', function(e) {
            $('#save_data').prop('disabled', true);
            $('.error-msg').html('');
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
                        $('#add_party_modal').modal('hide');
                        $('#add_group_modal').modal('hide');
                        $('#viewModal').modal('hide');
                        $('#whatsappModal').modal('hide');
                        $('#emailModal').modal('hide');
                        $('#wpnoModal').modal('hide');
                        $('.form_proccessing').html('');
                        $('#save_data').prop('disabled', false);
                        Swal.fire("Success!", response.msg, "success");
                        $('.data-table').DataTable().ajax.reload();
                    } else {
                        $('.form_proccessing').html('');
                        $('#save_data').prop('disabled', false);
                        $.each(response.error, function(prefix, val) {
                            $('span.' + prefix + '_error').text(val).show().delay(5000)
                                .fadeOut();
                        });
                    }
                },
                error: function() {
                    $('#save_data').prop('disabled', false);
                    alert('Error');
                }
            });
            return false;
        });


        $(".select2").select2({
            placeholder: "Default",
            width: "100%",
            ajax: {
                url: "{{ url('getGroups') }}",
                type: "post",
                allowClear: true,
                dataType: 'json',
                delay: 250,
                data: function(params) {
                    return {
                        searchTerm: params.term,
                    };
                },
                processResults: function(response) {
                    return {
                        results: response
                    };
                },
                cache: true
            }
        });

        function addChatId(id) {
            $('#viewModal form')[0].reset();
            $('#viewModal').modal('show');
            document.getElementById('party_id').value = id;

        };

        function addWhatsAppChatId(id) {
            $('#whatsappModal form')[0].reset();
            $('#whatsappModal').modal('show');
            document.getElementById('whats_party_id').value = id;

        };

        function addEmail(id) {
            $('#emailModal form')[0].reset();
            $('#emailModal').modal('show');
            document.getElementById('email').value = id;
        };

        function addWhatsAppNo(id) {
            $('#wpnoModal form')[0].reset();
            $('#wpnoModal').modal('show');
            document.getElementById('whatsapp_no').value = id;
        };

        function editParty(id) {
            // Get party data via AJAX
            $.ajax({
                url: "{{ route('get.party') }}",
                type: "POST",
                data: {
                    party_id: id,
                    _token: $('meta[name="csrf-token"]').attr('content')
                },
                success: function(response) {
                    if (response.st === 'success') {
                        $('#edit_party_id').val(id);
                        $('#edit_party_name').val(response.data.party_name);
                        $('#edit_details').val(response.data.details);
                        $('#editPartyModal').modal('show');
                    }
                }
            });
        }

        // Separate handler for edit form
        $('.edit-form-submit').on('submit', function(e) {
            $('#update_party_btn').prop('disabled', true);
            $('.edit-error-msg').html('');
            $('.edit-form_proccessing').html('Please wait...');
            e.preventDefault();

            var aurl = $(this).attr('action');
            var form = $(this);
            var formdata = new FormData(form[0]);

            $.ajax({
                type: "POST",
                url: aurl,
                cache: false,
                contentType: false,
                processData: false,
                data: formdata,
                success: function(response) {
                    if (response.st === 'success') {
                        $('#editPartyModal').modal('hide');
                        $('.edit-form_proccessing').html('');
                        $('#update_party_btn').prop('disabled', false);
                        Swal.fire("Success!", response.msg, "success");
                        $('.data-table').DataTable().ajax.reload();
                    } else {
                        $('.edit-form_proccessing').html('');
                        $('#update_party_btn').prop('disabled', false);
                        $.each(response.error, function(prefix, val) {
                            $('span.edit_' + prefix + '_error').text(val).show().delay(5000)
                                .fadeOut();
                        });
                    }
                },
                error: function() {
                    $('#update_party_btn').prop('disabled', false);
                    $('.edit-form_proccessing').html('');
                    Swal.fire("Error!", "Something went wrong", "error");
                }
            });
        });

        // function viewUpdateLog(id) {
        //     $.ajax({
        //         url: "{{ route('get.party') }}",
        //         type: "POST",
        //         data: {
        //             party_id: id,
        //             get_update_log: true,
        //             _token: $('meta[name="csrf-token"]').attr('content')
        //         },
        //         success: function(response) {
        //             if (response.st === 'success') {
        //                 let content = '';
        //                 if (response.update_log && response.update_log.length > 0) {
        //                     response.update_log.sort((a, b) => b.log_number - a.log_number).forEach(function(
        //                         log) {
        //                         content += `
    //                     <div class="card mb-2">
    //                         <div class="card-header">
    //                             <strong>Updated By: ${log.updated_by_name}</strong> - [${log.updated_at}]
    //                         </div>
    //                         <div class="card-body">
    //                             <strong>Previous Data:</strong><br>`;

        //                         // Only show fields that exist in previous_data
        //                         if (log.previous_data.party_name !== undefined) {
        //                             content += `Party Name: ${log.previous_data.party_name}<br>`;
        //                         }
        //                         if (log.previous_data.details !== undefined) {
        //                             content += `Details: ${log.previous_data.details}<br>`;
        //                         }

        //                         content += `
    //                         </div>
    //                     </div>
    //                 `;
        //                     });

        //                     // Apply scroll only if more than 5 records
        //                     if (response.update_log.length > 5) {
        //                         $('#updateLogModalBody').attr('style',
        //                             'height: 600px; overflow-y: scroll; border: 1px solid #ddd; padding: 15px;'
        //                         );
        //                     } else {
        //                         $('#updateLogModalBody').attr('style', 'padding: 15px;');
        //                     }
        //                 } else {
        //                     content = '<p>No update history found.</p>';
        //                     $('#updateLogModalBody').attr('style', 'padding: 15px;');
        //                 }
        //                 $('#updateLogContent').html(content);
        //                 $('#updateLogModal').modal('show');
        //             }
        //         }
        //     });
        // }
        function viewUpdateLog(id) {
            $.ajax({
                url: "{{ route('get.party') }}",
                type: "POST",
                data: {
                    party_id: id,
                    get_update_log: true,
                    _token: $('meta[name="csrf-token"]').attr('content')
                },
                success: function(response) {
                    if (response.st === 'success') {
                        let content = '';
                        if (response.update_log && response.update_log.length > 0) {
                            response.update_log.sort((a, b) => b.log_number - a.log_number).forEach(function(
                                log) {
                                content += `
                        <div class="card mb-2">
                            <div class="card-header">
                                <strong>Updated By: ${log.updated_by_name}</strong> - [${log.updated_at}]
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <strong>Updated Data:</strong><br>`;

                                // Show updated data in left column
                                if (log.updated_data && log.updated_data.party_name !== undefined) {
                                    content += `Party Name: ${log.updated_data.party_name}<br>`;
                                }
                                if (log.updated_data && log.updated_data.details !== undefined) {
                                    content += `Details: ${log.updated_data.details}<br>`;
                                }

                                content += `
                                    </div>
                                    <div class="col-md-6">
                                        <strong>Previous Data:</strong><br>`;

                                // Show previous data in right column
                                if (log.previous_data.party_name !== undefined) {
                                    content += `Party Name: ${log.previous_data.party_name}<br>`;
                                }
                                if (log.previous_data.details !== undefined) {
                                    content += `Details: ${log.previous_data.details}<br>`;
                                }

                                content += `
                                    </div>
                                </div>
                            </div>
                        </div>`;
                            });

                            // Apply scroll only if more than 5 records
                            if (response.update_log.length > 5) {
                                $('#updateLogModalBody').attr('style',
                                    'height: 600px; overflow-y: scroll; border: 1px solid #ddd; padding: 15px;'
                                );
                            } else {
                                $('#updateLogModalBody').attr('style', 'padding: 15px;');
                            }
                        } else {
                            content = '<p>No update history found.</p>';
                            $('#updateLogModalBody').attr('style', 'padding: 15px;');
                        }
                        $('#updateLogContent').html(content);
                        $('#updateLogModal').modal('show');
                    }
                }
            });
        }
    </script>
@endsection
