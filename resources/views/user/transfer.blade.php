@extends('user.template')
@section('main-section')
    <?php $types = config('global.transction_type_list'); ?>
    @php $selectedType = request('type', 'inr'); @endphp
    <div class="page-header">
        <div>
            <h2 class="main-content-title tx-24 mg-b-5"><strong>Business Transfers</strong></h2>
            <ol class="breadcrumb">
                <li class="breadcrumb-item">Send payments to business partners globally</li>
            </ol>
        </div>
        <div class="d-flex">
            <button class="btn custom-btn mr-2" id="removeCurrencyBtn">
                <i class="fas fa-globe ml-2"></i> Exchange Rates
            </button>
            <button class="btn custom-btn mr-2" id="addCurrencyBtn">
                <i class="fas fa-plus-circle ml-2"></i> New Transfer
            </button>
        </div>
    </div>
    <div class="responsive-background">
        <div class="collapse navbar-collapse show" id="navbarSupportedContent">
            <div class="advanced-search">
                <div class="row align-items-center">
                    <div class="col-md-12">
                        <table id="myTable">
                            <div class="row">
                                <div class="col-md-3">
                                    <div class="form-group mb-lg-0">
                                        <div class="input-group">
                                            <div class="input-group-prepend">
                                                <div class="input-group-text">
                                                    From Date:
                                                </div>
                                            </div>
                                            <input class="form-control fc-datepicker fromdate" id="fromdate"
                                                name="fromdate" placeholder="YYYY-MM-DD" type="text" autocomplete="off">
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
                                            <input class="form-control fc-datepicker todate" id="todate" name="todate"
                                                placeholder="YYYY-MM-DD" type="text" autocomplete="off">
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group mb-lg-0">
                                        <div class="input-group" style="flex-wrap:nowrap;">
                                            <div class="input-group-prepend">
                                                <div class="input-group-text">
                                                    Select Type
                                                </div>
                                            </div>
                                            <select class="form-control type" id="type" name="type"
                                                style="text-transform: uppercase;">
                                                <option value="" disabled>select type</option>
                                                @foreach ($types as $type)
                                                    <option value="{{ $type }}"
                                                        {{ $selectedType === $type ? 'selected' : '' }}>
                                                        {{ strtoupper($type) }}
                                                    </option>
                                                @endforeach
                                            </select>

                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-1">
                                    <div class="text-right">
                                        <button type="submit" class="btn btn-primary" id="filter">Apply</button>
                                    </div>
                                </div>
                            </div>
                        </table>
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
                                        <th style="width: 2%;">Sr</th>
                                        <th style="width: 15%;">Date</th>
                                        <th style="width: 1%;">User</th>
                                        <th style="width: 10%;">Party</th>
                                        <th style="width: 70%;">Description</th>
                                        <th style="width: 100px;">Debit</th>
                                        <th style="width: 100px;">Credit</th>
                                        <th style="width: 100px;">Closing Balance</th>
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
                maxDate: 0,
            });
        });

        $(document).ready(function() {
            let table = $('#table_list_data').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: "{{ route('user.transfer.data') }}",
                    data: function(d) {
                        d.fromdate = $('#fromdate').val();
                        d.todate = $('#todate').val();
                        d.type = $('#type').val();
                    }
                },
                columns: [{
                        data: 'srn'
                    },
                    {
                        data: 'timest'
                    },
                    {
                        data: 'user_name'
                    },
                    {
                        data: 'party'
                    },
                    {
                        data: 'note'
                    },
                    {
                        data: 'debit'
                    },
                    {
                        data: 'credit'
                    },
                    {
                        data: 'balance'
                    }
                ]
            });

            $('#filter').on('click', function() {
                table.ajax.reload();
            });

            if ($('#type').val()) {
                table.ajax.reload();
            }
        });
    </script>
@endsection
