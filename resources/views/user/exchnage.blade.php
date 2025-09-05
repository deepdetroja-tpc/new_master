@extends('user.template')
@section('main-section')
    <?php $types = config('global.transction_type_list'); ?>
    @php
        $todayDate = now()->format('Y-m-d');
    @endphp
    <div class="page-header">
        <div>
            <h2 class="main-content-title tx-24 mg-b-5"><strong>Currency Conversions</strong></h2>
            <ol class="breadcrumb">
                <li class="breadcrumb-item">Exchange currencies at competitive rates</li>
            </ol>
        </div>
        <div class="d-flex">
            <button class="btn custom-btn mr-2" id="removeCurrencyBtn">
                <i class="fas fa-star mr-2"></i> Watchlist
            </button>

            <button class="btn custom-btn mr-2" id="addCurrencyBtn">
                <i class="fas fa-sync-alt mr-2"></i> Refresh Rates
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
                                <div class="col-md-2">
                                    <div class="form-group mb-lg-0">
                                        <select name="currency_dropdown" id="currency_dropdown" class="form-control"
                                            style="text-transform: uppercase;">
                                            <option value="" disabled selected>select currency</option>
                                            @foreach (@$dropdownOptions as $option)
                                                <option value="{{ $option['info'] }}">{{ $option['label'] }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <div class="form-group mb-lg-0">
                                        <div class="input-group">
                                            <button type="submit" class="btn btn-primary" id="apply_filter"><i
                                                    class="fe fe-filter mr-1"></i>
                                                Filter
                                            </button>
                                            <button type="reset" class="btn btn-danger ml-2"
                                                id="apply_reset">Clear</button>
                                        </div>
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
                                        <th style="width: 14%;">Date</th>
                                        <th style="width: 4%">User</th>
                                        <th style="width: 10%;">Party Name</th>
                                        <th>Note</th>
                                        <th style="width: 8%">Actual Rate</th>
                                        <?php foreach ($types as $type) { ?>
                                        <th style="width: 13%;"><?php echo $type; ?> Amount</th>
                                        <?php } ?>
                                    </tr>
                                </thead>
                                <tbody>
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <td colspan="6" class="text-right">Total</td>
                                        <?php foreach ($types as $type) { ?>
                                        <td class="text-right" id="<?php echo $type; ?>_total"></td>
                                        <?php } ?>
                                    </tr>
                                </tfoot>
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
            $('.fc-datepicker').datepicker({
                dateFormat: 'yy-mm-dd',
                showOtherMonths: true,
                selectOtherMonths: true,
                maxDate: 0
            });
            load_data();
        });

        function load_data(fromdate = '{{ $todayDate }}', todate = '{{ $todayDate }}', currency_dropdown = '', ) {
            var column = [{
                    data: 'srn',
                    name: 'srn'
                },
                {
                    data: 'timest',
                    name: 'timest'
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
                    data: 'note',
                    name: 'note'
                },
                {
                    data: 'actual_rate',
                    name: 'actual_rate'
                },
            ];
            var newtype = 6;
            var newtypetarget = [];
            <?php foreach ($types as $type) { ?>
            var type = {
                data: '<?php echo $type; ?>_amount',
                name: '<?php echo $type; ?>_amount',
            }
            newtypetarget.push(newtype);
            newtype++;
            column.push(type);
            <?php } ?>
            $('.data-table').DataTable({
                columnDefs: [{
                    className: 'dt-right',
                    targets: newtypetarget
                }],
                order: [
                    [1, 'desc']
                ],
                iDisplayLength: 10,
                processing: true,
                serverSide: true,
                {{-- searching: false,
                bLengthChange: false, --}}
                ajax: {
                    data: {
                        fromdate: fromdate,
                        todate: todate,
                        currency_dropdown: currency_dropdown,
                    }
                },
                columns: column
            });
            $.ajax({
                type: 'POST',
                url: "{{ url('getExchTotal') }}",
                data: {
                    fromdate: fromdate,
                    todate: todate,
                    currency_dropdown: currency_dropdown,
                },
                success: function(data) {
                    <?php foreach ($types as $type) { ?>
                    $("#<?php echo $type; ?>_total").html(0);
                    <?php } ?>
                    $.each(data, function() {
                        <?php foreach ($types as $type) { ?>
                        $("#<?php echo $type; ?>_total").html(data.<?php echo $type; ?>_total);
                        <?php } ?>
                    });
                }
            });
        }

        $('#apply_filter').click(function() {
            var fromdate = $('#fromdate').val();
            var todate = $('#todate').val();
            var currency_dropdown = $('#currency_dropdown').val();
            $('#table_list_data').DataTable().destroy();
            load_data(fromdate, todate, currency_dropdown);
        });

        $('#apply_reset').click(function() {
            $('#fromdate').val('{{ $todayDate }}');
            $('#todate').val('{{ $todayDate }}');
            $('#table_list_data').DataTable().destroy();
            $('#currency_dropdown').prop('selectedIndex', 0).trigger('change');
            load_data();
        })
    </script>
@endsection
