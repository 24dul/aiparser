<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\WhatsappWebhookController;

Route::get('/webhook/test', [WhatsappWebhookController::class, 'test']);

Route::post('/webhook/whatsapp', [WhatsappWebhookController::class, 'receive']);
