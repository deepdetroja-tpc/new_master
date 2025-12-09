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
    <!-- Confirmation Modal -->
    <div id="confirm_action_modal" class="modal fade" role="dialog" aria-labelledby="confirmModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="confirmModalLabel">Confirm Transaction</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="confirm_srn">
                    <input type="hidden" id="confirm_currency">
                    <input type="hidden" id="confirm_status">
                    <div class="row">
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="d-flex">DR Party</label>
                                <input type="text" class="form-control" id="confirm_dr_party" readonly>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="float-left">DR Party Amount</label>
                                <input type="text" class="form-control" id="confirm_dr_amount" readonly>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="d-flex">CR Party</label>
                                <input type="text" class="form-control" id="confirm_cr_party" readonly>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="float-left">CR Party Amount</label>
                                <input type="text" class="form-control" id="confirm_cr_amount" readonly>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="float-left">Transfer Amount</label>
                                <input type="number" class="form-control" id="confirm_amount" readonly>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="float-left">Description</label>
                                <input type="text" class="form-control" id="confirm_description" readonly>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-lg-12">
                            <div class="form-group">
                                <label class="float-left">Notes</label>
                                <textarea class="form-control" rows="2" id="confirm_note" readonly></textarea>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer" style="display: block">
                    <div id="confirmation-message" class="alert alert-warning text-center">
                        <p id="confirm_action_text">Are you sure you want to perform this action?</p>
                        <button type="button" id="confirm_yes" class="btn btn-danger">Yes
                            <div class="spinner-border text-light d-none"
                                style="width: 1rem; height: 1rem; border-width: 0.15em; margin-left: 5px;" role="status">
                            </div>
                        </button>
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">No</button>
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
            // $(document).on('click', '.status-btn', function() {
            //     var srn = $(this).data('srn');
            //     var currency = $(this).data('currency');
            //     var status = $(this).data('status');
            //     var row = $(this).closest('tr');
            //     var button = $(this);

            //     var statusText = status === 'success' ? 'Approve' : 'Reject';

            //     Swal.fire({
            //         title: 'Are you sure?',
            //         text: "Do you want to " + statusText + " this transaction?",
            //         icon: 'warning',
            //         showCancelButton: true,
            //         confirmButtonColor: status === 'success' ? '#28a745' : '#dc3545',
            //         cancelButtonColor: '#6c757d',
            //         confirmButtonText: 'Yes, ' + statusText + '!',
            //         cancelButtonText: 'Cancel'
            //     }).then((result) => {
            //         if (result.isConfirmed) {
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
            //                     Swal.close();

            //                     if (res.success) {
            //                         Swal.fire({
            //                             icon: 'success',
            //                             title: 'Updated!',
            //                             text: 'Transaction has been ' +
            //                                 statusText + 'd successfully.',
            //                             timer: 1500,
            //                             showConfirmButton: false
            //                         });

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
            //                         title: 'Error!',
            //                         text: 'Failed to update status.'
            //                     });
            //                 }
            //             });
            //         }
            //     });
            // });

            // $(document).on('click', '.status-btn', function() {
            //     var srn = $(this).data('srn');
            //     var currency = $(this).data('currency');
            //     var status = $(this).data('status');
            //     var row = $(this).closest('tr');

            //     // Get transaction data from the row
            //     var rowData = table.row(row).data();
            //     console.log("rowData.dr_party_balance", rowData.dr_party_balance);

            //     // Populate modal fields
            //     $('#confirm_srn').val(srn);
            //     $('#confirm_currency').val(currency);
            //     $('#confirm_status').val(status);
            //     $('#confirm_dr_party').val(rowData.dr_party);
            //     $('#confirm_cr_party').val(rowData.cr_party);
            //     $('#confirm_amount').val(rowData.amount);
            //     $('#confirm_description').val(rowData.description || rowData.note || '');
            //     $('#confirm_note').val(rowData.long_note || rowData.note || '');
            //     $('#confirm_dr_amount').val(rowData.dr_party_balance || '');
            //     $('#confirm_cr_amount').val(rowData.cr_party_balance || '');

            //     // Update confirmation text
            //     var actionText = status === 'success' ? 'approve' : 'reject';
            //     $('#confirm_action_text').text('Are you sure you want to ' + actionText +
            //         ' this transaction?');

            //     // Show modal
            //     $('#confirm_action_modal').modal('show');
            // });

            // Handle Yes button click in modal
            $(document).on('click', '#confirm_yes', function() {
                var srn = $('#confirm_srn').val();
                var currency = $('#confirm_currency').val();
                var status = $('#confirm_status').val();
                var statusText = status === 'success' ? 'Approve' : 'Reject';

                $('.spinner-border').removeClass('d-none');
                $('#confirm_yes').prop('disabled', true);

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
                        $('.spinner-border').addClass('d-none');
                        $('#confirm_yes').prop('disabled', false);
                        $('#confirm_action_modal').modal('hide');

                        if (res.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Updated!',
                                text: 'Transaction has been ' + statusText +
                                    'd successfully.',
                                timer: 1500,
                                showConfirmButton: false
                            });

                            table.ajax.reload(null, false);
                            rejectTable.ajax.reload(null, false);
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error!',
                                text: res.message || 'Something went wrong!'
                            });
                        }
                    },
                    error: function() {
                        $('.spinner-border').addClass('d-none');
                        $('#confirm_yes').prop('disabled', false);
                        $('#confirm_action_modal').modal('hide');
                        Swal.fire({
                            icon: 'error',
                            title: 'Error!',
                            text: 'Failed to update status.'
                        });
                    }
                });
            });


            $(document).on('click', '.status-btn', function() {
                var srn = $(this).data('srn');
                var currency = $(this).data('currency');
                var status = $(this).data('status');
                var row = $(this).closest('tr');
                var rowData = table.row(row).data();

                console.log("srn,", srn);

                // Check if current srn exists as p_tran_id in another record OR if this row has p_tran_id
                $.ajax({
                    url: "{{ route('get_linked_transaction') }}",
                    type: "POST",
                    data: {
                        _token: "{{ csrf_token() }}",
                        srn: srn,
                        p_tran_id: rowData.p_tran_id
                    },
                    success: function(response) {
                        // console.log("rowData---", response);
                        if (response && Object.keys(response).length > 0) {
                            showModalWithBothTransactions(srn, currency, status, rowData,
                                response);
                        } else {
                            showModalWithSingleTransaction(srn, currency, status, rowData);
                        }
                    },
                    error: function() {
                        showModalWithSingleTransaction(srn, currency, status, rowData);
                    }
                });
            });

            function showModalWithSingleTransaction(srn, currency, status, rowData) {
                // console.log("rowData.long_note", rowData.long_note);

                $('#confirm_srn').val(srn);
                $('#confirm_currency').val(currency);
                $('#confirm_status').val(status);
                $('#confirm_dr_party').val(rowData.dr_party);
                $('#confirm_cr_party').val(rowData.cr_party);
                $('#confirm_amount').val(rowData.amount);
                $('#confirm_description').val(rowData.description || rowData.note || '');
                $('#confirm_note').val(rowData.long_note || rowData.note || '');
                $('#confirm_dr_amount').val(rowData.dr_party_balance || '');
                $('#confirm_cr_amount').val(rowData.cr_party_balance || '');

                var actionText = status === 'success' ? 'approve' : 'reject';
                $('#confirm_action_text').text('Are you sure you want to ' + actionText + ' this transaction?');
                $('#confirm_action_modal').modal('show');
            }

            function showModalWithBothTransactions(srn, currency, status, rowData, linkedData) {
                // console.log("called", rowData);
                // console.log("linkedData", linkedData);
                var long_text = rowData.long_note || rowData.note || '';
                var linkedData_long_text = linkedData.long_note || linkedData.note || '';
                // console.log("long_text", long_text);


                var modalBody = `
        <input type="hidden" id="confirm_srn" value="${srn}">
        <input type="hidden" id="confirm_currency" value="${currency}">
        <input type="hidden" id="confirm_status" value="${status}">
        
        <h6 class="text-primary mb-3">Transaction 1</h6>
        <div class="row">
            <div class="col-lg-6">
                <div class="form-group">
                    <label class="d-flex">DR Party</label>
                    <input type="text" class="form-control" value="${rowData.dr_party}" readonly>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="form-group">
                    <label class="float-left">DR Party Amount</label>
                    <input type="text" class="form-control" value="${rowData.dr_party_balance || ''}" readonly>
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-lg-6">
                <div class="form-group">
                    <label class="d-flex">CR Party</label>
                    <input type="text" class="form-control" value="${rowData.cr_party}" readonly>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="form-group">
                    <label class="float-left">CR Party Amount</label>
                    <input type="text" class="form-control" value="${rowData.cr_party_balance || ''}" readonly>
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-lg-6">
                <div class="form-group">
                    <label class="float-left">Transfer Amount</label>
                    <input type="number" class="form-control" value="${rowData.amount}" readonly>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="form-group">
                    <label class="float-left">Description</label>
                    <input type="text" class="form-control" value="${rowData.note || ''}" readonly>
                </div>
            </div>
        </div>
        <div class="row">
                        <div class="col-lg-12">
                            <div class="form-group">
                                <label class="float-left">Notes</label>
                                   <textarea class="form-control" rows="2" readonly>${long_text || ''}</textarea>
                            </div>
                        </div>
                    </div>
        
        <hr class="my-4">
        
        <h6 class="text-success mb-3">Transaction 2 (Linked)</h6>
        <div class="row">
            <div class="col-lg-6">
                <div class="form-group">
                    <label class="d-flex">DR Party</label>
                    <input type="text" class="form-control" value="${linkedData.dr_party}" readonly>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="form-group">
                    <label class="float-left">DR Party Amount</label>
                    <input type="text" class="form-control" value="${linkedData.dr_party_balance || ''}" readonly>
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-lg-6">
                <div class="form-group">
                    <label class="d-flex">CR Party</label>
                    <input type="text" class="form-control" value="${linkedData.cr_party}" readonly>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="form-group">
                    <label class="float-left">CR Party Amount</label>
                    <input type="text" class="form-control" value="${linkedData.cr_party_balance || ''}" readonly>
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-lg-6">
                <div class="form-group">
                    <label class="float-left">Transfer Amount</label>
                    <input type="number" class="form-control" value="${linkedData.amount}" readonly>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="form-group">
                    <label class="float-left">Description</label>
                    <input type="text" class="form-control" value="${linkedData.note || ''}" readonly>
                </div>
            </div>
        </div>
         <div class="row">
                        <div class="col-lg-12">
                            <div class="form-group">
                                <label class="float-left">Notes</label>
                                   <textarea class="form-control" rows="2" readonly>${linkedData_long_text || ''}</textarea>
                            </div>
                        </div>
                    </div>
        
    `;

                $('#confirm_action_modal .modal-body').html(modalBody);

                var actionText = status === 'success' ? 'approve' : 'reject';
                $('#confirm_action_text').text('Are you sure you want to ' + actionText + ' this transaction?');
                $('#confirm_action_modal').modal('show');
            }

        });

        // Reset modal when it closes
        $('#confirm_action_modal').on('hidden.bs.modal', function() {
            // Reset to original single transaction structure
            var originalModalBody = `
        <input type="hidden" id="confirm_srn">
        <input type="hidden" id="confirm_currency">
        <input type="hidden" id="confirm_status">
        <div class="row">
            <div class="col-lg-6">
                <div class="form-group">
                    <label class="d-flex">DR Party</label>
                    <input type="text" class="form-control" id="confirm_dr_party" readonly>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="form-group">
                    <label class="float-left">DR Party Amount</label>
                    <input type="text" class="form-control" id="confirm_dr_amount" readonly>
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-lg-6">
                <div class="form-group">
                    <label class="d-flex">CR Party</label>
                    <input type="text" class="form-control" id="confirm_cr_party" readonly>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="form-group">
                    <label class="float-left">CR Party Amount</label>
                    <input type="text" class="form-control" id="confirm_cr_amount" readonly>
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-lg-6">
                <div class="form-group">
                    <label class="float-left">Transfer Amount</label>
                    <input type="number" class="form-control" id="confirm_amount" readonly>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="form-group">
                    <label class="float-left">Description</label>
                    <input type="text" class="form-control" id="confirm_description" readonly>
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-lg-12">
                <div class="form-group">
                    <label class="float-left">Notes</label>
                    <textarea class="form-control" rows="2" id="confirm_note" readonly></textarea>
                </div>
            </div>
        </div>
    `;

            // Reset modal body to original structure
            $('#confirm_action_modal .modal-body').html(originalModalBody);

            // Clear all values
            $('#confirm_srn').val('');
            $('#confirm_currency').val('');
            $('#confirm_status').val('');
            $('#confirm_dr_party').val('');
            $('#confirm_cr_party').val('');
            $('#confirm_amount').val('');
            $('#confirm_description').val('');
            $('#confirm_note').val('');
            $('#confirm_dr_amount').val('');
            $('#confirm_cr_amount').val('');
            $('#confirm_action_text').text('');
        });
    </script>
@endsection
