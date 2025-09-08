<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\MasterController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');



Route::post('/webhook-response/{bot_id}', [MasterController::class, 'handleWebhook'])->withoutMiddleware(\App\Http\Middleware\Authenticate::class);
Route::post('/whatsapp-response',[MasterController::class,'handleWhatsappWebhook'])->withoutMiddleware(\App\Http\Middleware\Authenticate::class);