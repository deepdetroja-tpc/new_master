@extends('Admin.template')
@section('main-section')
    <div class="page-header">
        <div>
            <h2 class="main-content-title tx-24 mg-b-5">Group</h2>
            <ol class="breadcrumb">
                <li class="breadcrumb-item">Master</li>
                <li class="breadcrumb-item active" aria-current="page">group List</li>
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

    <div id="group_parties_modal" class="modal fade" role="dialog" aria-labelledby="groupPartiesLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="groupPartiesLabel">Group Parties</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="gp_group_id" value="">
                    <div class="mb-3">
                        <strong>Parties</strong>
                        <div class="mt-2" id="gp_party_grid" style="display:grid;grid-template-columns:repeat(5, minmax(0, 1fr));gap:8px;"></div>
                    </div>
                    <hr>
                    <form id="gp_add_form" action="{{ route('group.party.add') }}" method="post">
                        @csrf
                        <input type="hidden" name="group_id" id="gp_add_group_id" value="">
                        <div class="form-group">
                            <label for="gp_party_name">Add Party Name<span class="tx-danger">*</span></label>
                            <input type="text" class="form-control" name="party_name" id="gp_party_name" placeholder="Enter party name" >
                            <span class="float-left tx-danger error_text party_name_error" id="gp_party_name_error"></span>
                        </div>
                        <div class="modal-footer px-0">
                            <button class="btn btn-primary" id="gp_add_btn" type="submit">Add</button>
                            <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                        </div>
                    </form>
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
                                        <th>Group Name</th>
                                        @if (config('services.messaging.telegram.enabled'))
                                            <th>Chat ID</th>
                                        @endif
                                        @if (config('services.messaging.whatsapp.enabled'))
                                            <th>Whatsapp Chat ID</th>
                                        @endif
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
                        <input type="hidden" name="table" value="groups">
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
                        <input type="hidden" name="table" value="groups">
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
                        data: 'id',
                        name: 'id'
                    },
                    {
                        data: 'user_name',
                        name: 'user_name'
                    },
                    {
                        data: 'group_name',
                        name: 'group_name'
                    },
                    @if (config('services.messaging.telegram.enabled'))
                        {
                            data: 'chat_id',
                            name: 'chat_id'
                        },
                    @endif
                    @if (config('services.messaging.whatsapp.enabled'))
                        {
                            data: 'whatsapp_chat_id',
                            name: 'whatsapp_chat_id'
                        }
                    @endif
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

        var gpAllParties = [];

        function renderGroupParties(list) {
            const $grid = $('#gp_party_grid');
            $grid.empty();
            if (!list || list.length === 0) {
                $grid.append('<div class="text-muted">No parties found</div>');
                return;
            }
            list.forEach(function(item){
                var label = $('<div>').text(item.party_name).html();
                $grid.append('<div class="border rounded px-2 py-1" style="white-space:normal; overflow:visible; word-break:break-word;">' + label + '</div>');
            });
        }

        function openGroupParties(groupId, groupName) {
            $('#groupPartiesLabel').text('Group: ' + groupName);
            $('#gp_group_id').val(groupId);
            $('#gp_add_group_id').val(groupId);
            $('#gp_party_name').val('');
            $('#gp_party_name_error').text('');
            $('#group_parties_modal').modal('show');
            $.post("{{ route('group.parties') }}", { _token: $('meta[name="csrf-token"]').attr('content'), group_id: groupId })
                .done(function(res){
                    if (res.st === 'success') {
                        gpAllParties = res.data || [];
                        renderGroupParties(gpAllParties);
                    } else {
                        gpAllParties = [];
                        renderGroupParties(gpAllParties);
                    }
                })
                .fail(function(){ gpAllParties = []; renderGroupParties(gpAllParties); });
        }

        $('#gp_add_form').on('submit', function(e){
            e.preventDefault();
            const form = this;
            const formData = new FormData(form);
            $('#gp_add_btn').prop('disabled', true);
            $.ajax({
                type: 'POST',
                url: $(form).attr('action'),
                data: formData,
                processData: false,
                contentType: false
            }).done(function(response){
                if (response.st === 'success') {
                    Swal.fire('Success!', response.msg, 'success');
                    openGroupParties($('#gp_add_group_id').val(), $('#groupPartiesLabel').text().replace('Group: ', ''));
                } else if (response.error) {
                    $.each(response.error, function(prefix, val) {
                        $('span.' + prefix + '_error').text(val).show().delay(5000).fadeOut();
                    });
                }
            }).fail(function(){
                alert('Error');
            }).always(function(){
                $('#gp_add_btn').prop('disabled', false);
            });
        });
    </script>
@endsection
