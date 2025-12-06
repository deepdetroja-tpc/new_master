@extends('Admin.template')
@section('main-section')
    <style>
        .modal-dialog {
            max-width: 600px;
        }

        .custom-swal {
            display: flex;
            flex-direction: row;
            align-items: center;
        }

        .custom-swal-icon {
            display: inline-block;
            margin-right: 10px;
        }

        .custom-content {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
        }

        @media (max-width: 768px) {

            .table.data-table th:nth-child(2),
            .table.data-table td:nth-child(2) {
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
            }
        }

        .error_text {
            font-size: 16px;
        }

        tr.child-linked td {
            border-top: none !important;
        }

        /* Default (large screens) */
        tr.child-linked td:last-child .btn {
            margin-top: -35px !important;
        }

        /* Medium screens (tablets) */
        @media (max-width: 992px) {
            tr.child-linked td:last-child .btn:nth-child(1) {
                margin-top: -45px !important;
            }

            tr.child-linked td:last-child .btn:nth-child(2) {
                margin-top: -10px !important;
            }

            tr.parent-linked td:last-child .btn:nth-child(1) {
                margin-top: -12px !important;
            }

            tr.parent-linked td:last-child .btn:nth-child(2) {
                margin-top: 3px !important;
            }
        }

        /* Small screens (mobile phones) */
        @media (max-width: 576px) {
            tr.child-linked td:last-child .btn:nth-child(1) {
                margin-top: -45px !important;
            }

            tr.child-linked td:last-child .btn:nth-child(2) {
                margin-top: -10px !important;
            }

            tr.parent-linked td:last-child .btn:nth-child(1) {
                margin-top: -12px !important;
            }

            tr.parent-linked td:last-child .btn:nth-child(2) {
                margin-top: 3px !important;
            }
        }


        /* Make child rows slightly indented and visually lighter */
        tr.child-linked td:first-child {
            /* font-style: italic; */
        }
    </style>
    <div class="page-header">
        <div>
            <h2 class="main-content-title tx-24 mg-b-5">Pending Transaction <span style="text-transform: uppercase;"></h2>
            <ol class="breadcrumb">
                <li class="breadcrumb-item">Master</li>
                <li class="breadcrumb-item active" aria-current="page">Pending Transaction list</li>
            </ol>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-12">
            <div class="card custom-card">
                <div class="card-header-divider">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table data-table  table-hover table-fw-widget" id="pending-transactions-table"
                                width="100%">
                                <thead>
                                    <tr>
                                        <th>Sr</th>
                                        <th>User Name</th>
                                        <th>Currency</th>
                                        <th>Date/Time</th>
                                        <th>DR Party</th>
                                        <th>CR Party</th>
                                        <th>Amount</th>
                                        <th>Status</th>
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

    <div class="page-header">
        <div>
            <h2 class="main-content-title tx-24 mg-b-5">Reject Transaction <span style="text-transform: uppercase;"></h2>
            <ol class="breadcrumb">
                <li class="breadcrumb-item">Master</li>
                <li class="breadcrumb-item active" aria-current="page">Reject Transaction list</li>
            </ol>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-12">
            <div class="card custom-card">
                <div class="card-header-divider">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table data-table table-striped table-hover table-fw-widget"
                                id="reject-transactions-table" width="100%">
                                <thead>
                                    <tr>
                                        <th>Sr</th>
                                        <th>User Name</th>
                                        <th>Currency</th>
                                        <th>Date/Time</th>
                                        <th>DR Party</th>
                                        <th>CR Party</th>
                                        <th>Amount</th>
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
@endsection
@section('scripts')
    <script type="text/javascript">
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });

        $(document).ready(function() {
            const USER_TYPE = {{ $user_type }};
            var table = $('#pending-transactions-table').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: "{{ route('pending_transaction') }}",
                    data: {
                        status: 'pending'
                    }
                },
                columns: [{
                        data: 'srn',
                        name: 'srn'
                    },
                    {
                        data: 'user_name',
                        name: 'user_name'
                    },
                    {
                        data: 'currency',
                        name: 'currency'
                    },
                    {
                        data: 'timest',
                        name: 'timest'
                    },
                    {
                        data: 'dr_party',
                        name: 'dr_party'
                    },
                    {
                        data: 'cr_party',
                        name: 'cr_party'
                    },
                    {
                        data: 'amount',
                        name: 'amount'
                    },
                    {
                        data: 'status_action',
                        name: 'status_action',
                        orderable: false,
                        searchable: false
                    },
                ],
                order: [],
                rowCallback: function(row, data) {
                    $(row).addClass(data.rowClass);
                },
                // initComplete: function() {
                //     // Hide "Status" column if user type ≠ 1
                //     if (USER_TYPE !== 1) {
                //         table.column(6).visible(false);
                //     }
                // }
            });

            var rejectTable = $('#reject-transactions-table').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: "{{ route('pending_transaction') }}",
                    data: {
                        status: 'reject'
                    }
                },
                columns: [{
                        data: 'srn',
                        name: 'srn'
                    },
                    {
                        data: 'user_name',
                        name: 'user_name'
                    },
                    {
                        data: 'currency',
                        name: 'currency'
                    },
                    {
                        data: 'timest',
                        name: 'timest'
                    },
                    {
                        data: 'dr_party',
                        name: 'dr_party'
                    },
                    {
                        data: 'cr_party',
                        name: 'cr_party'
                    },
                    {
                        data: 'amount',
                        name: 'amount'
                    }
                ]
            });

            // $(document).on('change', '.status-dropdown', function() {
            //     var srn = $(this).data('srn');
            //     var currency = $(this).data('currency');
            //     var status = $(this).val();
            //     var row = $(this).closest('tr');
            //     var dropdown = $(this);

            //     Swal.fire({
            //         title: 'Are you sure?',
            //         text: "Do you want to change the status to '" + status + "'?",
            //         icon: 'warning',
            //         showCancelButton: true,
            //         confirmButtonColor: '#3085d6',
            //         cancelButtonColor: '#d33',
            //         confirmButtonText: 'Yes, change it!',
            //         cancelButtonText: 'Cancel',
            //         customClass: {
            //             popup: 'custom-swal',
            //             title: 'custom-swal-title',
            //             content: 'custom-content'
            //         }
            //     }).then((result) => {
            //         if (result.isConfirmed) {
            //             //  Show single loader alert
            //             Swal.fire({
            //                 title: 'Processing...',
            //                 allowOutsideClick: false,
            //                 didOpen: () => {
            //                     Swal.showLoading();
            //                 },
            //                 showConfirmButton: false
            //             });

            //             $.ajax({
            //                 url: "{{ route('update_status') }}",
            //                 type: "POST",
            //                 data: {
            //                     _token: "{{ csrf_token() }}",
            //                     srn: srn,
            //                     currency: currency,
            //                     status: status
            //                 },
            //                 success: function(res) {
            //                     Swal.close(); //  Hide loader

            //                     if (res.success) {
            //                         Swal.fire({
            //                             icon: 'success',
            //                             title: 'Updated!',
            //                             text: 'Transaction status has been changed successfully.',
            //                             timer: 1500,
            //                             showConfirmButton: false
            //                         });

            //                         //  Remove row after success
            //                         table.row(row).remove().draw(false);
            //                         rejectTable.ajax.reload(null, false);
            //                     } else {
            //                         Swal.fire({
            //                             icon: 'error',
            //                             title: 'Error!',
            //                             text: res.message ||
            //                                 'Something went wrong!'
            //                         });
            //                     }
            //                 },
            //                 error: function() {
            //                     Swal.close();
            //                     Swal.fire({
            //                         icon: 'error',
            //                         title: 'Failed!',
            //                         text: 'Unable to update the status. Try again later.'
            //                     });
            //                 }
            //             });

            //         } else {
            //             // Reset dropdown if user cancels
            //             dropdown.val('pending');
            //         }
            //     });
            // });
            // Replace the dropdown change handler with this button click handler
            $(document).on('click', '.status-btn', function() {
                var srn = $(this).data('srn');
                var currency = $(this).data('currency');
                var status = $(this).data('status');
                var row = $(this).closest('tr');
                var button = $(this);

                var statusText = status === 'success' ? 'Approve' : 'Reject';

                Swal.fire({
                    title: 'Are you sure?',
                    text: "Do you want to " + statusText + " this transaction?",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: status === 'success' ? '#28a745' : '#dc3545',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Yes, ' + statusText + '!',
                    cancelButtonText: 'Cancel'
                }).then((result) => {
                    if (result.isConfirmed) {
                        Swal.fire({
                            title: 'Processing...',
                            allowOutsideClick: false,
                            didOpen: () => {
                                Swal.showLoading();
                            },
                            showConfirmButton: false
                        });

                        $.ajax({
                            url: "{{ route('update_status') }}",
                            type: "POST",
                            data: {
                                _token: "{{ csrf_token() }}",
                                srn: srn,
                                currency: currency,
                                status: status
                            },
                            success: function(res) {
                                Swal.close();

                                if (res.success) {
                                    Swal.fire({
                                        icon: 'success',
                                        title: 'Updated!',
                                        text: 'Transaction has been ' +
                                            statusText + 'd successfully.',
                                        timer: 1500,
                                        showConfirmButton: false
                                    });

                                    table.row(row).remove().draw(false);
                                    rejectTable.ajax.reload(null, false);
                                } else {
                                    Swal.fire({
                                        icon: 'error',
                                        title: 'Error!',
                                        text: res.message ||
                                            'Something went wrong!'
                                    });
                                }
                            },
                            error: function() {
                                Swal.close();
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Error!',
                                    text: 'Failed to update status.'
                                });
                            }
                        });
                    }
                });
            });



        });
    </script>
@endsection
