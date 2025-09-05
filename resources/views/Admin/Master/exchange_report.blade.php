@extends('Admin.template')
@section('main-section')
    <div class="page-header">
        <div>
            <h2 class="main-content-title tx-24 mg-b-5">Exchange report</h2>
            <ol class="breadcrumb">
                <li class="breadcrumb-item">Master</li>
                <li class="breadcrumb-item active" aria-current="page">Exchange report</li>
            </ol>
        </div>
    </div>
    <div class="row">
        @php
            $todayDate = now()->format('Y-m-d');
        @endphp
        <div class="col-md-3">
            <div class="form-group mb-lg-0">
                <div class="input-group">
                    <div class="input-group-prepend">
                        <div class="input-group-text">
                            From Date:
                        </div>
                    </div>
                    <input class="form-control fc-datepicker fromdate" id="fromdate" name="fromdate"
                        placeholder="YYYY-MM-DD" type="text" autocomplete="off" value="{{ $todayDate }}">
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="form-group mb-lg-0">
                <div class="input-group">
                    <div class="input-group-prepend">
                        <div class="input-group-text">
                            To Date:
                        </div>
                    </div>
                    <input class="form-control fc-datepicker todate" id="todate" name="todate" placeholder="YYYY-MM-DD"
                        type="text" autocomplete="off" value="{{ $todayDate }}">
                </div>
            </div>
        </div>
        <div class="col-md-2">
            <div class="form-group mb-lg-0">
                <select class="form-control type select2" id="user" name="user" style="text-transform: uppercase;"
                    multiple>
                    <option value="" disabled selected>Select User</option>
                    @if (@$users)
                        @foreach ($users as $user)
                            <option value="{{ $user->id }}">{{ $user->user_name }}</option>
                        @endforeach
                    @endif
                </select>
            </div>
        </div>
        <div class="col-md-2">
            <div class="form-group mb-lg-0">
                <div class="input-group">
                    <button type="submit" class="btn btn-primary" id="apply_filter"><i class="fe fe-filter mr-1"></i>
                        Filter
                    </button>
                    <button type="reset" class="btn btn-danger ml-2" id="apply_reset">Clear</button>
                </div>
            </div>
        </div>
        <div class="col-lg-12 pt-5">
            <div class="card custom-card">
                <div class="card-header-divider">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table data-table table-striped table-hover table-fw-widget" id="table_list_data"
                                width="100%">
                                <thead>
                                    <tr>
                                        <th>Sr</th>
                                        <th>Currency</th>
                                        <th>Sell</th>
                                        <th>Buy</th>
                                        <th>Differenciate</th>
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
        <div class="col-md-2 pt-3">
            <div class="form-group mb-lg-0">
                <div class="input-group">
                    <h2>Transaction data</h2>
                </div>
            </div>
        </div>
        <div class="col-lg-12 pt-2">
            <div class="card custom-card">
                <div class="card-header-divider">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table data-table table-striped table-hover table-fw-widget"
                                id="transaction_list_data" width="100%">
                                <thead>
                                    <tr>
                                        <th>Sr</th>
                                        <th>Date</th>
                                        <th>User</th>
                                        <th>Party</th>
                                        <th>Amount</th>
                                        <th>Note</th>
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
        $(document).ready(function() {
            $('.fc-datepicker').datepicker({
                dateFormat: 'yy-mm-dd',
                showOtherMonths: true,
                selectOtherMonths: true,
                maxDate: 0
            });
        });

        $(document).ready(function() {
            load_data();
            get_transaction_data();

            function load_data(fromdate = '', todate = '', user = '', type = 'summary') {
                if (fromdate && todate && new Date(todate) < new Date(fromdate)) {
                    Swal.fire("warning!", "To Date cannot be earlier than From Date", "error");
                    return;
                }
                $('#table_list_data').DataTable({
                    processing: true,
                    serverSide: true,
                    destroy: true,
                    ajax: {
                        url: "{{ route('exchange.report') }}",
                        data: {
                            type: 'summary',
                            fromdate: fromdate,
                            todate: todate,
                            user: user,
                            type: type
                        }
                    },
                    columns: [{
                            data: 'DT_RowIndex',
                            name: 'DT_RowIndex'
                        },
                        {
                            data: 'currency',
                            name: 'currency',
                            render: data => data.toUpperCase()
                        },
                        {
                            data: 'total_sold_amount',
                            name: 'total_sold_amount'
                        },
                        {
                            data: 'total_bought_amount',
                            name: 'total_bought_amount'
                        },
                        {
                            data: 'difference',
                            name: 'difference'
                        }
                    ]
                });
            }

            function get_transaction_data(fromdate = '', todate = '', user = '', type = 'transactions') {
                $('#transaction_list_data').DataTable({
                    processing: true,
                    serverSide: true,
                    destroy: true,
                    ajax: {
                        url: "{{ route('exchange.report') }}",
                        data: {
                            type: 'transactions',
                            fromdate: fromdate,
                            todate: todate,
                            user: user,
                            type: type
                        }
                    },
                    columns: [{
                            data: 'DT_RowIndex',
                            name: 'DT_RowIndex'
                        },
                        {
                            data: 'timest',
                            name: 'timest',
                        },
                        {
                            data: 'user_name',
                            name: 'user_name',
                            render: data => data.toUpperCase()
                        },
                        {
                            data: 'party_name',
                            name: 'party_name',
                            render: data => data.toUpperCase()
                        },
                        {
                            data: 'amount',
                            name: 'amount',
                            // render: function(data, type, row) {
                            //     return row.currency.toUpperCase() + " " + data;
                            // }
                        },
                        {
                            data: 'note',
                            name: 'note'
                        }
                    ]
                });
            }

            $('#apply_filter').click(function() {
                let fromdate = $('#fromdate').val();
                let todate = $('#todate').val();
                let user = $('#user').val();
                let type = $('input[name="type"]:checked').val();
                load_data(fromdate, todate, user, type);
                get_transaction_data(fromdate, todate, user, type);
            });

            $('#apply_reset').click(function() {
                let today = '{{ now()->format('Y-m-d') }}';
                $('#fromdate').val(today);
                $('#todate').val(today);
                $('#user').prop('selectedIndex', 0).trigger('change');
                $('input[name="type"]').prop('checked', false);
                load_data();
                get_transaction_data();
            });

            $(document).ready(function() {
                $("#user").select2({
                    allowClear: true,
                    closeOnSelect: false,
                    width: "100%",
                    templateResult: formatOption,
                    templateSelection: formatSelection
                });

                function formatOption(option) {
                    if (!option.id) {
                        return option.text;
                    }
                    var checked = $("#user").val() && $("#user").val().includes(option.id) ?
                        'checked' : '';
                    return $(
                        `<label><input type="checkbox" class="party-checkbox" data-id="${option.id}" ${checked}> ${option.text}</label>`
                    );
                }

                function formatSelection(option) {
                    return option.text;
                }

                $(document).on("change", ".party-checkbox", function() {
                    var selected = $("#user").val() || [];
                    var id = $(this).data("id");

                    if ($(this).is(":checked")) {
                        if (!selected.includes(id)) {
                            selected.push(id);
                        }
                    } else {
                        selected = selected.filter(value => value != id);
                    }
                    $("#user").val(selected).trigger("change");
                });
            });
        });
    </script>
@endsection
