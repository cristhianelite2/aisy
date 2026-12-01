<?php

use App\Http\Controllers\Api\ProspectImportController;
use App\Http\Controllers\Api\WhatsAppWebhookController;
use Illuminate\Support\Facades\Route;

Route::post('/webhooks/whatsapp/{slug}', [WhatsAppWebhookController::class, 'handle'])
    ->middleware('throttle:60,1')
    ->name('api.whatsapp.webhook');

Route::post('/prospectos', [ProspectImportController::class, 'store'])
    ->middleware('throttle:30,1')
    ->name('api.prospects.import');
