<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\MasterController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});


Route::controller(AuthController::class)->group(function () {
    Route::get('/', 'login');
    Route::get('/login', 'login')->name('login');
    Route::post('/login', 'login_data');
    Route::get('/change_password_form', 'change_password_form')->name('change_password_form');
    Route::post('change_password', 'change_password');
    Route::get('/logout', 'logout');
});

Route::middleware('auth')->group(function () {
    Route::controller(MasterController::class)->group(function () {
        Route::match(['get', 'post'], 'dashboard', [MasterController::class, 'dashboard'])->name('dashboard');
        Route::get('/party_list', 'party_list')->name('party_list');
        Route::post('/add_party', 'add_party');
        Route::post('/add_group', 'add_group');
        Route::post('/add-chat-id', 'addChatId')->name('add.chatid');
        Route::post('/add-whatsapp-id', 'addWPChatId')->name('add.wp.chatid');
        Route::post('/add-email', 'addEmail')->name('add.email');
        Route::post('/add-whatsapp-no', 'addWpNo')->name('add.wpno');
        Route::post('/getGroups', 'getGroups');
        Route::get('/group_wise_data', 'group_wise_data');
        Route::post('/getDrparty', 'getDrparty');
        Route::post('/getCrparty', 'getCrparty');
        Route::post('/getUser', 'getUser');
        Route::post('/getAmount', 'getAmount');
        Route::post('/getDrData', 'getDrData');
        Route::get('/transaction/{type}', 'transaction')->name('transaction');
        Route::post('/submit_transaction', 'submit_transaction');
        Route::get('/report_list', 'report_list')->name('report_list');

        Route::get('/pending_transaction', 'pending_transaction')->name('pending_transaction');
        Route::post('/pending_transaction/update_status', 'update_status')->name('update_status');


        Route::get('/statement_list', 'statement_list')->name('statement_list');
        Route::get('/all_statement_list', 'all_statement_list')->name('all_statement_list');
        Route::get('/party_report', 'party_report')->name('party_report');
        Route::post('/getExchTotal', 'getExchTotal');
        Route::get('/exchange_currency', 'exchange_currency')->name('exchange_currency');
        Route::post('/submit_exchange_currency', 'submit_exchange_currency');
        Route::get('/convert/{convert_type}/{type}', 'convert')->name('convert');
        Route::post('/submit_convert', 'submit_convert');
        Route::post('/getpurchaseavg', 'getpurchaseavg');
        Route::get('/export_party_bal', 'exportBal')->name('export_party_bal');
        Route::get('/all_cur_statement_pdf', 'all_statementPdf')->name('all_cur_statement_pdf');
        Route::get('/statement_pdf', 'statementPdf')->name('statement_pdf');
        Route::get('/statement_excel', 'exportStatementExcel')->name('statement_excel');
        Route::get('/all_currency_horizontal', 'all_currency_horizontal')->name('all_currency_horizontal');
        Route::get('/commission_transfer', 'commission_transfer')->name('commission_transfer');
        Route::get('/statement_checkup', 'statement_checkup')->name('statement_checkup');
        Route::post('/getPartyBal', 'getPartyBal');
        Route::post('/delete_entry', 'delete_entry');
        Route::get('/webhook', 'webhookData')->name('webhook.data');
        Route::get('/viewWebhookData', 'viewWebhookData')->name('webhook.data.view');
        Route::get('/get-chat-messages', 'getChatMessages')->name('get.chat.messages');
        Route::get('/get-rate', 'getCurrencyTransactions');
        Route::get('/exchange_report', 'getExchangeReport')->name('exchange.report');
        Route::get('/group_list', 'groupIndex')->name('get.groups');
        Route::post('/get-group-parties', 'getGroupParties')->name('group.parties');
        Route::post('/add-quick-party', 'addQuickPartyToGroup')->name('group.party.add');
        Route::get('/cron', 'getCronIndex')->name('get.cron');
        Route::post('/submit-cron-data', 'submit_cron_data')->name('submit_cron_data');
        Route::post('/submit-broadcast-data', 'submitBroadCastData')->name('submit_broadcast_data');
        Route::post('/broadcast-image', 'broadcastImage')->name('broadcast.image');
        Route::post('/update-cron-status', 'updateCronStatus')->name('update_cron_status');
        Route::get('/chat/download-csv', 'downloadCsv')->name('admin.chat.download.csv');
        Route::get('/chat/download-pdf', 'downloadPdf')->name('chat.download.pdf');
        Route::get('/module', 'getModulePage')->name('get.module');
        Route::post('/module', 'saveModule')->name('save.module');
        Route::post('/save-note', 'saveNote')->name('save.note');
        Route::post('/upload/document', 'uploadDocument')->name('save.document');
        Route::get('/transaction/view-attachment/{id}/{type}', 'viewAttachment')->name('transaction.view.attachment');

        Route::post('/pending-transaction', 'pendingTransaction')->name('pending-transaction');
        Route::post('/update-party', 'updateParty')->name('update.party');
        Route::post('/get-party', 'getParty')->name('get.party');
        Route::post('/get_linked_transaction', [MasterController::class, 'getLinkedTransaction'])->name('get_linked_transaction');
    });
});
