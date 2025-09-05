@extends('Admin.template')
@section('main-section')
    <style>
        .select2-results__options {
            overflow-y: auto !important;
            scrollbar-width: thin !important;
        }
        .json-container {
            background: #f4f4f4;
            padding: 15px;
            border-radius: 5px;
            font-size: 14px;
            font-family: monospace;
            white-space: pre-wrap;
            word-wrap: break-word;
        }

        .message-image {
            cursor: pointer;
        }

        .normal-image {
            width: 200px;
            height: auto;
            border-radius: 10px;
            margin-top: 10px;
            transition: transform 0.3s ease, width 0.3s ease;
            cursor: pointer;
        }

        .zoomed-image {
            width: auto;
            transform: translate(40%, 38%) scale(1.9);
            transition: transform 0.3s ease, width 0.3s ease;
            z-index: 1000;
            padding: 10px;
            border-radius: 15px !important;
        }

        .message-cell {
            max-width: 400px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .dataTables_processing {
            display: none !important;
        }

        .page-header {
            justify-content: flex-start !important;
        }

        .platform-radio-wrapper {
            margin: 20px 80px;
        }

        .platform-label {
            font-weight: bold;
            display: block;
            margin-bottom: 10px;
        }

        .platform-box-group {
            display: flex;
            gap: 10px;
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
            padding: 10px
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
            <h2 class="main-content-title tx-24 mg-b-5">Webhook</h2>
            <ol class="breadcrumb">
                <li class="breadcrumb-item">Master</li>
                <li class="breadcrumb-item active" aria-current="page">Webhook</li>
            </ol>
        </div>
        <div id="sourceFilterWrapper" style="margin-bottom: 10px;">
            <div class="platform-radio-wrapper">
                <h5>Select Platform:</h5>
                <div class="platform-box-group">
                    <label class="platform-box active" style="padding-left:20px;padding-right:20px">
                        <input type="radio" name="sourceFilter" value=""> All
                    </label>
                    <label class="platform-box">
                        <input type="radio" name="sourceFilter" value="0"> Telegram
                    </label>
                    <label class="platform-box">
                        <input type="radio" name="sourceFilter" value="1"> WhatsApp
                    </label>
                </div>
            </div>
        </div>

        {{-- <div class="form-group" style="margin-left: 80px;">
        <select id="groupFilter" class="form-control" style="width: 200px;margin-top:10px">
            <option value="" disabled selected>Select Group</option>
            <option value="">All</option>
            @foreach ($groupNames as $groupName)
                <option value="{{ $groupName }}">{{ $groupName }}</option>
            @endforeach
        </select>
    </div> --}}

        <div class="form-group" style="margin-top: 10px;">
            <select id="groupFilter" class="form-control" style="width: 200px;margin-top:10px">
                <option value="" disabled selected>Select Group</option>
                <option value="">All</option>
                @foreach ($groupNames as $group)
                    <option value="{{ $group->group_name }}" data-source="{{ $group->source_type }}">
                        {{ $group->group_name }}
                    </option>
                @endforeach
            </select>
        </div>
    </div>
    <div class=" row">
        <div class="col-lg-12">
            <div class="card custom-card">
                <div class="card-header-divider">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table data-table table-striped table-hover" id="table_list_data" width="100%">
                                <thead>
                                    <tr>
                                        <th style="width:10px;">Sr</th>
                                        <th>Chat ID</th>
                                        <th>Comm Type</th>
                                        <th>Message</th>
                                        <th>Platform</th>
                                      	<th>Account Name</th>
                                        <th>Date</th>
                                        <th>View</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="modal fade" id="viewModal" tabindex="-1" aria-labelledby="viewModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="viewModalLabel">Webhook Data</h5>
                </div>
                <div class="modal-body">
                    <pre id="jsonData" class="json-container"></pre>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
    <!-- Modal for displaying messages -->
    <div class="modal fade" id="messageModal" tabindex="-1" role="dialog" aria-labelledby="messageModalLabel"
        aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <div style="margin: auto" class="d-flex justify-content-center align-items-center">
                        <h5 class="modal-title" id="messageModalLabel" style="margin:0px 25px 0px 0px"></h5>
                        <div id="downloadCsvBtnContainer" class="mx-auto"></div>
                    </div>
                    <button type="button" class="close m-0" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body" id="message-list" style="max-height: 80vh; overflow-y: auto; padding: 10px;">
                    <!-- Chat messages will be displayed here -->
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
        $(document).ready(function() {
            let table = $('.data-table').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: "{{ route('webhook.data') }}",
                    data: function(d) {
                        d.source_type = $('input[name="sourceFilter"]:checked').val();
                        d.group_name = $('#groupFilter').val();
                    }
                },
                order: [
                    [0, "desc"]
                ],
                columns: [{
                        data: 'id',
                        name: 'id'
                    },
                    // {
                    //     data: 'chat_id',
                    //     name: 'chat_id',
                    //     render: function(data, type, row) {
                    //         let groupId = row.group_id ?? '';
                    //         let sourceType = row.source_type ?? '';
                    //         return '<a href="javascript:void(0);" class="view-chat" data-chat_id="' +
                    //             data + '" data-group_id="' + groupId + '" data-source_type="' +
                    //             sourceType + '">' + data + '</a>';
                    //     }
                    // },
                    {
                        data: 'display_id',  // Use the new display_id field
                        name: 'display_id',
                        render: function(data, type, row) {
                            let groupId = row.group_id ?? '';
                            let sourceType = row.source_type ?? '';
                            let actualChatId = row.chat_id;
                            let groupName = row.group_name ?? '';
                            let fullName = row.full_name ?? '';
                            return '<a href="javascript:void(0);" class="view-chat"' +
                            ' data-chat_id="' + actualChatId + '"' +
                            ' data-group_id="' + groupId + '"' +
                            ' data-source_type="' + sourceType + '"' +
                            ' data-full_name="' + fullName.replace(/"/g, '&quot;') + '"' +
                            ' data-group_name="' + groupName.replace(/"/g, '&quot;') + '"' +
                            '>' + data + '</a>';
                        }
                    },
                    {
                        data: 'group_name',
                        name: 'group_name'
                    },
                    {
                        data: 'message',
                        name: 'message',
                        render: function(data, type, row) {
                            return '<div class="message-cell" title="' + data + '">' + data +
                                '</div>';
                        }
                    },
                    {
                        data: 'source_type',
                        name: 'source_type'
                    },
                    {
                        data: 'source_account',
                        name: 'source_account'
                    },
                    {
                        data: 'created_at',
                        name: 'created_at'
                    },
                    {
                        data: 'view',
                        name: 'view',
                        orderable: false,
                        searchable: false
                    },
                ]
            });

            // When the platform (sourceFilter) radio is changed
            $('input[name="sourceFilter"]').on('change', function() {
                $('.platform-box').removeClass('active');
                $(this).closest('.platform-box').addClass('active');
                let selectedPlatform = $('input[name="sourceFilter"]:checked').val();

                // Filter group dropdown options
                $('#groupFilter option').each(function() {
                    let groupOption = $(this);
                    let groupSource = groupOption.data('source');

                    // Always show "All" or default option (no data-source)
                    if (typeof groupSource === 'undefined') {
                        groupOption.show();
                        return;
                    }

                    // Show/Hide based on selected platform
                    if (selectedPlatform === "" || groupSource == selectedPlatform) {
                        groupOption.show();
                    } else {
                        groupOption.hide();
                    }
                });

                // Reset group filter when platform changes
                $('#groupFilter').val("");

                // Reload the table
                table.ajax.reload();
            });

            // Reload table when group dropdown changes
            $('#groupFilter').on('change', function() {
                table.ajax.reload();
            });


            // $('#sourceFilter, #groupFilter').on('change', function () {
            //     table.ajax.reload();
            // });

            $(document).on('click', '.view-chat', function() {
                var chatId = $(this).data('chat_id');
                var groupId = $(this).data('group_id') || null;
                var sourceType = $(this).data('source_type');
                var groupName = $(this).data('group_name');
              	var fullName = $(this).data('full_name');
                fetchChatMessages(chatId, groupId, sourceType,groupName,fullName);
                $('#messageModal').modal('show');
            });

        });

        function viewData(id) {
            $.ajax({
                url: "{{ route('webhook.data.view') }}",
                type: "GET",
                data: {
                    id: id
                },
                success: function(response) {
                    let webhookData = response.data;
                    //console.log(webhookData,"webhookData");
                    if (!webhookData) {
                        alert('No data found.');
                        return;
                    }
                    let formattedData = {
                        date: response.created_at || 'N/A',
                        //message: webhookData?.body || webhookData?.message || webhookData?.result || 'N/A',
                        message: webhookData || webhookData?.body || webhookData?.data || webhookData
                            ?.message || webhookData?.result || webhookData?.data?.message?.body ||
                            webhookData?.data?.body || 'N/A',

                        id: webhookData?.id || webhookData?.chat_id || webhookData?.result?.message_id ||
                            'N/A'
                    };

                    if (typeof formattedData.data === "string") {
                        try {
                            formattedData.data = JSON.parse(formattedData.data);
                        } catch (e) {
                            console.error("Invalid JSON:", e);
                        }
                    }

                    $('#jsonData').text(JSON.stringify(formattedData, null, 4));
                    $('#viewModal').modal('show');
                },

                error: function() {
                    alert('Failed to fetch data');
                }
            });
        };

        function fetchChatMessages(chatId, groupId = null, sourceType = null,groupName = null,clickedFullName = '') {
            $.ajax({
                url: "{{ route('get.chat.messages') }}",
                type: "GET",
                data: {
                    chat_id: chatId,
                    group_id: groupId,
                    sourceType: sourceType,
                    groupName: groupName
                },
                success: function(response) {
                    if (response.success) {
                        let modalTitle = 'Chat';
                        let csvUrl =
                            `{{ url('chat/download-csv') }}?chat_id=${encodeURIComponent(chatId)}`;

                        let pdfUrl = `{{ url('chat/download-pdf') }}?chat_id=${encodeURIComponent(chatId)}`;

                        if (groupId) {
                            csvUrl += `&group_id=${encodeURIComponent(groupId)}`;
                            pdfUrl += `&group_id=${encodeURIComponent(groupId)}`;
                        }
                        if (sourceType) {
                            csvUrl += `&source_type=${encodeURIComponent(sourceType)}`;
                            pdfUrl += `&source_type=${encodeURIComponent(sourceType)}`;
                        }

                        if (groupName && groupName.toLowerCase() !== 'private') {
                            let cleanGroupName = groupName.replace(/<[^>]+>/g, '');
                            cleanGroupName = cleanGroupName.replace(/^[GP]:\s*/i, '');
                            modalTitle = 'Chat of Group ' + cleanGroupName;
                        } else if (clickedFullName) {
                            modalTitle = 'Chat with ' + clickedFullName;
                        } else {
                            modalTitle = response.group_name;
                        }

                        $('#messageModalLabel').text(modalTitle);
                        $('#message-list').html(response.html);

                        $('#downloadCsvBtnContainer').html(`
                                <a href="${csvUrl}" target="_blank" class="btn btn-sm btn-success">
                                    <i class="fas fa-download me-1"></i>Download CSV
                                </a>
  								<a href="${pdfUrl}" target="_blank" class="btn btn-sm btn-danger my-3">
                                    <i class="fas fa-file-pdf me-1"></i>Download PDF
                                </a>
                            `);

                        $('#message-list').scrollTop($('#message-list')[0].scrollHeight);
                    } else {
                        $('#message-list').html('<p>No messages found.</p>');
                        $('#downloadCsvBtnContainer').empty();
                    }
                },
                error: function() {
                    alert('Failed to fetch messages for this chat ID.');
                }
            });
        }

        $(document).on('click', '.click-zoom-image', function(event) {
            if ($(this).hasClass('zoomed-image')) {
                event.preventDefault();
            }
            $(this).toggleClass('zoomed-image normal-image');
        });
      
        $(document).ready(function() {
            $('#groupFilter').select2({
                placeholder: "-- Select Group --",
                width: '150%',
                dropdownAutoWidth: true,
                dropdownParent: $('#groupFilter').parent()
            });
        });
    </script>
@endsection
