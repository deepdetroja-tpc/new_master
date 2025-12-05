<?php $types = config('global.transction_type_list'); ?>
@php
    $user = Auth::user();
    $enabledModules = config('visible_modules.enabled_modules')[auth()->id()] ?? [];
@endphp
{{-- <div class="main-sidebar main-sidebar-sticky side-menu">
    <div class="main-sidebar-body">
        <ul class="nav">
            <li class="nav-label">MENU</li>
            @if (in_array('dashboard', $enabledModules))
                <li class="nav-item {{ @$title == 'dashboard' ? 'active' : '' }}">
                    <a class="nav-link" href="{{ route('dashboard') }}"><i class="fas fa-tachometer-alt"></i><span
                            class="sidemenu-label">Dashboard</span></a>
                </li>
            @endif
            @if (in_array('party_list', $enabledModules))
                <li class="nav-item {{ @$title == 'party_list' ? 'active' : '' }}">
                    <a class="nav-link" href="{{ url('/party_list') }}"><i class="fa fa-users"></i><span
                            class="sidemenu-label">Party</span></a>
                </li>
            @endif

            @if (in_array('group_list', $enabledModules))
                <li class="nav-item {{ @$title == 'group_list' ? 'active' : '' }}">
                    <a class="nav-link" href="{{ url('/group_list') }}"><i class="fa fa-users"></i><span
                            class="sidemenu-label">Group</span></a>
                </li>
            @endif
            @foreach ($types as $type)
                @php $key = "transaction_$type"; @endphp
                @if (in_array($key, $enabledModules))
                    <li class="nav-item {{ @$title == $key ? 'active' : '' }}">
                        <a class="nav-link" href="{{ url('transaction/' . $type) }}"><i class="fas fa-exchange"></i>
                            <span class="sidemenu-label">Transaction {{ strtoupper($type) }}</span></a>
                    </li>
                @endif
            @endforeach
            @if (in_array('exchange_currency', $enabledModules))
                <li class="nav-item {{ @$title == 'exchange_currency' ? 'active' : '' }}">
                    <a class="nav-link" href="{{ url('/exchange_currency') }}"><i
                            class="fa-solid fa-money-bills"></i><span class="sidemenu-label">Exchange
                            Currency</span></a>
                </li>
            @endif
            @foreach ($types as $type)
                @if (!in_array($type, ['inr', 'eur', 'gbp']))
                    @php
                        $purchaseKey = "purchase_$type";
                        $salesKey = "sales_$type";
                    @endphp

                    @if (in_array($purchaseKey, $enabledModules))
                        <li class="nav-item {{ @$title == $purchaseKey ? 'active' : '' }}">
                            <a class="nav-link" href="{{ url('/convert/purchase/' . $type) }}">
                                <i class="fa-solid fa-money-bills"></i>
                                <span class="sidemenu-label">Purchase {{ strtoupper($type) }}</span>
                            </a>
                        </li>
                    @endif

                    @if (in_array($salesKey, $enabledModules))
                        <li class="nav-item {{ @$title == $salesKey ? 'active' : '' }}">
                            <a class="nav-link" href="{{ url('/convert/sales/' . $type) }}">
                                <i class="fa-solid fa-money-bills"></i>
                                <span class="sidemenu-label">Sales {{ strtoupper($type) }}</span>
                            </a>
                        </li>
                    @endif
                @endif
            @endforeach
            @if (in_array('report_list', $enabledModules))
                <li class="nav-item {{ @$title == 'report_list' ? 'active' : '' }}">
                    <a class="nav-link" href="{{ url('/report_list') }}"><i class="far fa-file-text"></i><span
                            class="sidemenu-label">Report</span></a>
                </li>
            @endif
            @if (in_array('statement_list', $enabledModules))
                <li class="nav-item {{ @$title == 'statement_list' ? 'active' : '' }}">
                    <a class="nav-link" href="{{ url('/statement_list') }}"><i class="fa fa-bank"></i><span
                            class="sidemenu-label">Statement</span></a>
                </li>
            @endif
            @if (in_array('all_statement_list', $enabledModules))
                <li class="nav-item {{ @$title == 'all_statement_list' ? 'active' : '' }}">
                    <a class="nav-link" href="{{ url('/all_statement_list') }}"><i class="fa fa-bank"></i><span
                            class="sidemenu-label">All Currency Statement</span></a>
                </li>
            @endif
            @if (in_array('party_report', $enabledModules))
                <li class="nav-item {{ @$title == 'party_report' ? 'active' : '' }}">
                    <a class="nav-link" href="{{ url('/party_report') }}"><i class="far fa-file-text"></i><span
                            class="sidemenu-label">Party Balance Report</span></a>
                </li>
            @endif
            @if (in_array('commission_transfer', $enabledModules))
                <li class="nav-item {{ @$title == 'commission_transfer' ? 'active' : '' }}">
                    <a class="nav-link" href="{{ url('/commission_transfer') }}"><i class="fas fa-exchange"></i><span
                            class="sidemenu-label">Commission Transfer</span></a>
                </li>
            @endif
            @if (in_array('statement_checkup', $enabledModules))
                <li class="nav-item {{ @$title == 'statement_checkup' ? 'active' : '' }}">
                    <a class="nav-link" href="{{ url('/statement_checkup') }}"><i class="far fa-check-circle"></i><span
                            class="sidemenu-label">Statement Checkup</span></a>
                </li>
            @endif
            @if (in_array('exchange_report', $enabledModules))
                <li class="nav-item {{ @$title == 'exchange report' ? 'active' : '' }}">
                    <a class="nav-link" href="{{ route('exchange.report') }}"><i class="far fa-file-text"></i><span
                            class="sidemenu-label">Exchange Report</span></a>
                </li>
            @endif
            @if (($user && $user->user_name == 'jp') || $user->user_name == 'test')
                <li class="nav-item {{ @$data['title'] == 'webhook' ? 'active' : '' }}">
                    <a class="nav-link" href="{{ route('webhook.data') }}"><i class="fas fa-exchange"></i><span
                            class="sidemenu-label">Webhook</span></a>
                </li>
            @endif
            @if (in_array('cron', $enabledModules))
                <li class="nav-item {{ @$title == 'cron' ? 'active' : '' }}">
                    <a class="nav-link" href="{{ route('get.cron') }}"><i class="far fa-file-text"></i><span
                            class="sidemenu-label">Cron</span></a>
                </li>
            @endif
        </ul>
    </div>
</div> --}}


<div class="main-sidebar main-sidebar-sticky side-menu">
    <div class="main-sidebar-body">
        <ul class="nav">
            <li class="nav-label">MENU</li>

            <!-- Check if any modules are enabled -->
            @if (empty($enabledModules))
                <!-- Show all items if no modules are enabled -->
                <li class="nav-item {{ @$title == 'dashboard' ? 'active' : '' }}">
                    <a class="nav-link" href="{{ route('dashboard') }}"><i class="fas fa-tachometer-alt"></i><span
                            class="sidemenu-label">Dashboard</span></a>
                </li>
                <li class="nav-item {{ @$title == 'party_list' ? 'active' : '' }}">
                    <a class="nav-link" href="{{ url('/party_list') }}"><i class="fa fa-users"></i><span
                            class="sidemenu-label">Party</span></a>
                </li>
                <li class="nav-item {{ @$title == 'group_list' ? 'active' : '' }}">
                    <a class="nav-link" href="{{ url('/group_list') }}"><i class="fa fa-users"></i><span
                            class="sidemenu-label">Group</span></a>
                </li>
                @foreach ($types as $type)
                    @php $key = "transaction_$type"; @endphp
                    <li class="nav-item {{ @$title == $key ? 'active' : '' }}">
                        <a class="nav-link" href="{{ url('transaction/' . $type) }}"><i class="fas fa-exchange"></i>
                            <span class="sidemenu-label">Transaction {{ strtoupper($type) }}</span></a>
                    </li>
                @endforeach

                <li class="nav-item {{ @$title == 'pending_transaction' ? 'active' : '' }}">
                    <a class="nav-link" href="{{ url('/pending_transaction') }}"><i class="far fa-file-text"></i><span
                            class="sidemenu-label">Pending
                            Transaction</span></a>
                </li>

                <li class="nav-item {{ @$title == 'exchange_currency' ? 'active' : '' }}">
                    <a class="nav-link" href="{{ url('/exchange_currency') }}"><i
                            class="fa-solid fa-money-bills"></i><span class="sidemenu-label">Exchange
                            Currency</span></a>
                </li>
                @foreach ($types as $type)
                    {{-- @if (!in_array($type, ['inr', 'eur', 'gbp'])) --}}
                    @php
                        $purchaseKey = "purchase_$type";
                        $salesKey = "sales_$type";
                    @endphp

                    <li class="nav-item {{ @$title == $purchaseKey ? 'active' : '' }}">
                        <a class="nav-link" href="{{ url('/convert/purchase/' . $type) }}">
                            <i class="fa-solid fa-money-bills"></i>
                            <span class="sidemenu-label">Purchase {{ strtoupper($type) }}</span>
                        </a>
                    </li>

                    <li class="nav-item {{ @$title == $salesKey ? 'active' : '' }}">
                        <a class="nav-link" href="{{ url('/convert/sales/' . $type) }}">
                            <i class="fa-solid fa-money-bills"></i>
                            <span class="sidemenu-label">Sales {{ strtoupper($type) }}</span>
                        </a>
                    </li>
                    {{-- @endif --}}
                @endforeach
                <li class="nav-item {{ @$title == 'report_list' ? 'active' : '' }}">
                    <a class="nav-link" href="{{ url('/report_list') }}"><i class="far fa-file-text"></i><span
                            class="sidemenu-label">Report</span></a>
                </li>
                <li class="nav-item {{ @$title == 'statement_list' ? 'active' : '' }}">
                    <a class="nav-link" href="{{ url('/statement_list') }}"><i class="fa fa-bank"></i><span
                            class="sidemenu-label">Statement</span></a>
                </li>
                <li class="nav-item {{ @$title == 'all_statement_list' ? 'active' : '' }}">
                    <a class="nav-link" href="{{ url('/all_statement_list') }}"><i class="fa fa-bank"></i><span
                            class="sidemenu-label">All Currency Statement</span></a>
                </li>
                <li class="nav-item {{ @$title == 'party_report' ? 'active' : '' }}">
                    <a class="nav-link" href="{{ url('/party_report') }}"><i class="far fa-file-text"></i><span
                            class="sidemenu-label">Party Balance Report</span></a>
                </li>
                <li class="nav-item {{ @$title == 'commission_transfer' ? 'active' : '' }}">
                    <a class="nav-link" href="{{ url('/commission_transfer') }}"><i class="fas fa-exchange"></i><span
                            class="sidemenu-label">Commission Transfer</span></a>
                </li>
                <li class="nav-item {{ @$title == 'statement_checkup' ? 'active' : '' }}">
                    <a class="nav-link" href="{{ url('/statement_checkup') }}"><i class="far fa-check-circle"></i><span
                            class="sidemenu-label">Statement Checkup</span></a>
                </li>
                <li class="nav-item {{ @$title == 'exchange_report' ? 'active' : '' }}">
                    <a class="nav-link" href="{{ route('exchange.report') }}"><i class="far fa-file-text"></i><span
                            class="sidemenu-label">Exchange Report</span></a>
                </li>
                 @if (config('services.messaging.telegram.enabled') || config('services.messaging.whatsapp.enabled'))
                    @if (($user && $user->user_name == 'jp') || $user->user_name == 'test' || || $user->user_name == 'book')
                        <li class="nav-item {{ @$data['title'] == 'webhook' ? 'active' : '' }}">
                            <a class="nav-link" href="{{ route('webhook.data') }}">
                                <i class="fas fa-exchange"></i>
                                <span class="sidemenu-label">Webhook</span>
                            </a>
                        </li>
                    @endif
                @endif
                @if (config('services.messaging.telegram.enabled') || config('services.messaging.whatsapp.enabled'))
                    <li class="nav-item {{ @$title == 'cron' ? 'active' : '' }}">
                        <a class="nav-link" href="{{ route('get.cron') }}"><i class="far fa-file-text"></i><span
                                class="sidemenu-label">Cron</span></a>
                    </li>
                @endif
            @else
                @if (is_array($enabledModules) && in_array('dashboard', $enabledModules))
                    <li class="nav-item {{ @$title == 'dashboard' ? 'active' : '' }}">
                        <a class="nav-link" href="{{ route('dashboard') }}"><i class="fas fa-tachometer-alt"></i><span
                                class="sidemenu-label">Dashboard</span></a>
                    </li>
                @endif
                @if (is_array($enabledModules) && in_array('party_list', $enabledModules))
                    <li class="nav-item {{ @$title == 'party_list' ? 'active' : '' }}">
                        <a class="nav-link" href="{{ url('/party_list') }}"><i class="fa fa-users"></i><span
                                class="sidemenu-label">Party</span></a>
                    </li>
                @endif
                @if (is_array($enabledModules) && in_array('group_list', $enabledModules))
                    <li class="nav-item {{ @$title == 'group_list' ? 'active' : '' }}">
                        <a class="nav-link" href="{{ url('/group_list') }}"><i class="fa fa-users"></i><span
                                class="sidemenu-label">Group</span></a>
                    </li>
                @endif
                @foreach ($types as $type)
                    @php
                        $key = "transaction_$type"; // Dynamically create the transaction key
                    @endphp
                    @if (is_array($enabledModules) && in_array($key, $enabledModules))
                        <!-- Check if it's in the enabled modules array -->
                        <li class="nav-item {{ @$title == $key ? 'active' : '' }}">
                            <!-- Set the active class if title matches key -->
                            <a class="nav-link" href="{{ url('transaction/' . $type) }}">
                                <i class="fas fa-exchange"></i>
                                <span class="sidemenu-label">Transaction {{ strtoupper($type) }}</span>
                            </a>
                        </li>
                    @endif
                @endforeach

                @if (is_array($enabledModules) && in_array('pending_transaction', $enabledModules))
                    <li class="nav-item {{ @$title == 'pending_transaction' ? 'active' : '' }}">
                        <a class="nav-link" href="{{ url('/pending_transaction') }}"><i
                                class="far fa-file-text"></i><span class="sidemenu-label">Pending
                                Transaction</span></a>
                    </li>
                @endif

                @if (is_array($enabledModules) && in_array('exchange_currency', $enabledModules))
                    {{-- @if (in_array('exchange_currency', $enabledModules)) --}}
                    <li class="nav-item {{ @$title == 'exchange_currency' ? 'active' : '' }}">
                        <a class="nav-link" href="{{ url('/exchange_currency') }}"><i
                                class="fa-solid fa-money-bills"></i><span class="sidemenu-label">Exchange
                                Currency</span></a>
                    </li>
                @endif
                @foreach ($types as $type)
                    @php
                        // Dynamically generate purchase and sales keys
                        $purchaseKey = "purchase_$type";
                        $salesKey = "sales_$type";
                    @endphp

                    <!-- Check if the purchase key exists in enabled modules -->
                    @if (is_array($enabledModules) && in_array($purchaseKey, $enabledModules))
                        <li class="nav-item {{ @$title == $purchaseKey ? 'active' : '' }}">
                            <a class="nav-link" href="{{ url('/convert/purchase/' . $type) }}">
                                <i class="fa-solid fa-money-bills"></i>
                                <span class="sidemenu-label">Purchase {{ strtoupper($type) }}</span>
                            </a>
                        </li>
                    @endif

                    <!-- Check if the sales key exists in enabled modules -->
                    @if (is_array($enabledModules) && in_array($salesKey, $enabledModules))
                        <li class="nav-item {{ @$title == $salesKey ? 'active' : '' }}">
                            <a class="nav-link" href="{{ url('/convert/sales/' . $type) }}">
                                <i class="fa-solid fa-money-bills"></i>
                                <span class="sidemenu-label">Sales {{ strtoupper($type) }}</span>
                            </a>
                        </li>
                    @endif
                @endforeach


                @if (is_array($enabledModules) && in_array('report_list', $enabledModules))
                    <li class="nav-item {{ @$title == 'report_list' ? 'active' : '' }}">
                        <a class="nav-link" href="{{ url('/report_list') }}"><i class="far fa-file-text"></i><span
                                class="sidemenu-label">Report</span></a>
                    </li>
                @endif
                @if (is_array($enabledModules) && in_array('statement_list', $enabledModules))
                    <li class="nav-item {{ @$title == 'statement_list' ? 'active' : '' }}">
                        <a class="nav-link" href="{{ url('/statement_list') }}"><i class="fa fa-bank"></i><span
                                class="sidemenu-label">Statement</span></a>
                    </li>
                @endif
                @if (is_array($enabledModules) && in_array('all_statement_list', $enabledModules))
                    <li class="nav-item {{ @$title == 'all_statement_list' ? 'active' : '' }}">
                        <a class="nav-link" href="{{ url('/all_statement_list') }}"><i class="fa fa-bank"></i><span
                                class="sidemenu-label">All Currency Statement</span></a>
                    </li>
                @endif
                @if (is_array($enabledModules) && in_array('party_report', $enabledModules))
                    <li class="nav-item {{ @$title == 'party_report' ? 'active' : '' }}">
                        <a class="nav-link" href="{{ url('/party_report') }}"><i class="far fa-file-text"></i><span
                                class="sidemenu-label">Party Balance Report</span></a>
                    </li>
                @endif
                @if (is_array($enabledModules) && in_array('commission_transfer', $enabledModules))
                    <li class="nav-item {{ @$title == 'commission_transfer' ? 'active' : '' }}">
                        <a class="nav-link" href="{{ url('/commission_transfer') }}"><i
                                class="fas fa-exchange"></i><span class="sidemenu-label">Commission
                                Transfer</span></a>
                    </li>
                @endif
                @if (is_array($enabledModules) && in_array('statement_checkup', $enabledModules))
                    <li class="nav-item {{ @$title == 'statement_checkup' ? 'active' : '' }}">
                        <a class="nav-link" href="{{ url('/statement_checkup') }}"><i
                                class="far fa-check-circle"></i><span class="sidemenu-label">Statement
                                Checkup</span></a>
                    </li>
                @endif
                @if (is_array($enabledModules) && in_array('exchange_report', $enabledModules))
                    <li class="nav-item {{ @$title == 'exchange report' ? 'active' : '' }}">
                        <a class="nav-link" href="{{ route('exchange.report') }}"><i
                                class="far fa-file-text"></i><span class="sidemenu-label">Exchange Report</span></a>
                    </li>
                @endif
                @if (config('services.messaging.telegram.enabled') || config('services.messaging.whatsapp.enabled'))
                    @if (($user && $user->user_name == 'jp') || $user->user_name == 'test')
                        <li class="nav-item {{ @$data['title'] == 'webhook' ? 'active' : '' }}">
                            <a class="nav-link" href="{{ route('webhook.data') }}">
                                <i class="fas fa-exchange"></i>
                                <span class="sidemenu-label">Webhook</span>
                            </a>
                        </li>
                    @endif
                @endif
                @if (config('services.messaging.telegram.enabled') || config('services.messaging.whatsapp.enabled'))
                    <li class="nav-item {{ @$title == 'cron' ? 'active' : '' }}">
                        <a class="nav-link" href="{{ route('get.cron') }}"><i class="far fa-file-text"></i><span
                                class="sidemenu-label">Cron</span></a>
                    </li>
                @endif
            @endif
        </ul>
    </div>
</div>




{{-- using loop to display --}}
{{-- <div class="main-sidebar main-sidebar-sticky side-menu">
    <div class="main-sidebar-body">
        <ul class="nav">
            <li class="nav-label">MENU</li>

            <!-- Display all by default, but filter the ones visible from the config -->

            @foreach (['dashboard', 'party_list', 'get.groups', 'exchange_currency', 'report_list', 'statement_list', 'all_statement_list', 'party_report', 'commission_transfer', 'statement_checkup', 'exchange.report', 'get.cron'] as $module)
                @if (in_array($module, $enabledModules) || empty($enabledModules))
                    <li class="nav-item {{ @$title == $module ? 'active' : '' }}">
                        <a class="nav-link" href="{{ route($module) }}"><i class="fa fa-users"></i><span
                                class="sidemenu-label">{{ ucfirst(str_replace('_', ' ', $module)) }}</span></a>
                    </li>
                @endif
            @endforeach

            <!-- For transaction types, filter as per enabled config -->
            @foreach ($types as $type)
                @php $transactionKey = "transaction_$type"; @endphp
                @if (in_array($transactionKey, $enabledModules) || empty($enabledModules))
                    <li class="nav-item {{ @$title == $transactionKey ? 'active' : '' }}">
                        <a class="nav-link" href="{{ url('transaction/' . $type) }}">
                            <i class="fas fa-exchange"></i><span class="sidemenu-label">
                                Transaction {{ strtoupper($type) }}</span></a>
                    </li>
                @endif

                @php
                    $purchaseKey = "purchase_$type";
                    $salesKey = "sales_$type";
                @endphp
                @if (in_array($purchaseKey, $enabledModules) || empty($enabledModules))
                    <li class="nav-item {{ @$title == $purchaseKey ? 'active' : '' }}">
                        <a class="nav-link" href="{{ url('/convert/purchase/' . $type) }}">
                            <i class="fa-solid fa-money-bills"></i><span class="sidemenu-label">Purchase
                                {{ strtoupper($type) }}</span>
                        </a>
                    </li>
                @endif
                @if (in_array($salesKey, $enabledModules) || empty($enabledModules))
                    <li class="nav-item {{ @$title == $salesKey ? 'active' : '' }}">
                        <a class="nav-link" href="{{ url('/convert/sales/' . $type) }}">
                            <i class="fa-solid fa-money-bills"></i><span class="sidemenu-label">Sales
                                {{ strtoupper($type) }}</span>
                        </a>
                    </li>
                @endif
            @endforeach
        </ul>
    </div>
</div> --}}
