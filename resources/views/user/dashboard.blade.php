@extends('user.template')
@section('main-section')
    <div class="page-header">
        <div>
            <h2 class="main-content-title tx-24 mg-b-5"><strong>Digital Account</strong></h2>
            <ol class="breadcrumb">
                <li class="breadcrumb-item">Manage your multi-currency account and transactions</li>
            </ol>
        </div>
        <div class="d-flex">
            <button class="btn custom-btn mr-2" id="addCurrencyBtn">
                <i class="fas fa-plus-circle ml-2"></i> Add Money
            </button>
            <button class="btn custom-btn mr-2" id="removeCurrencyBtn">
                <i class="fas fa-exchange-alt ml-2"></i> Exchange
            </button>
            <button class="btn custom-btn" id="convertCurrencyBtn">
                <i class="fas fa-paper-plane ml-2"></i> Send Money
            </button>
        </div>
    </div>
    <div class="wallet-banner text-white p-4 mb-5"
        style="background: linear-gradient(to right, #6a11cb, #2575fc); border-radius: 10px;">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h5>Total Account Balance</h5>
                <h2 class="font-weight-bold mt-4">
                    <span id="totalBalance">$ {{ number_format(array_sum($partyBalances), 2) }}</span>
                </h2>
            </div>
            <i class="fas fa-eye fa-sm" id="toggleEye" style="cursor: pointer;"></i>
        </div>
        <p class="text-white">Total value across all currencies</p>
    </div>
    <div class="row" id="currencies-container">
        @foreach ($partyBalances as $currency => $balance)
            <div class="col-md-4 mb-4">
                <a href="{{ route('user.transfer') }}?type={{ strtolower($currency) }}"
                    style="text-decoration: none; color: inherit;">
                    <div class="currency-box p-4 bg-white shadow border-15">
                        <h5 class="font-weight-normal">{{ strtoupper($currency) }}</h5>
                        <p class="currency-value" data-original="{{ number_format($balance, 2) }}">
                            @php
                                $symbol = $currencySymbols[strtolower($currency)] ?? '';
                            @endphp
                            <span style="font-size:16px;"><strong>{{ $symbol . number_format($balance, 2) }}</strong></span>
                        </p>
                    </div>
                </a>
            </div>
        @endforeach
    </div>
@endsection
@section('scripts')
    <script>
        $(document).ready(function() {
            let isBalanceVisible = true;
            $('#toggleEye').on('click', function() {
                isBalanceVisible = !isBalanceVisible;
                if (isBalanceVisible) {
                    $('#totalBalance').text('{{ number_format(array_sum($partyBalances), 2) }}');
                    $('.currency-value').each(function() {
                        $(this).text($(this).data('original')).removeClass('hidden-balance');
                    });
                    $('#toggleEye').removeClass('fa-eye-slash').addClass('fa-eye');
                } else {
                    $('#totalBalance').text('***');
                    $('.currency-value').each(function() {
                        $(this).text('***').addClass('hidden-balance');
                    });
                    $('#toggleEye').removeClass('fa-eye').addClass('fa-eye-slash');
                }
            });
        });
    </script>
@endsection
