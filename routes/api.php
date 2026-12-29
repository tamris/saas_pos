<?php

use App\Http\Controllers\MidtransWebhookController;
use Illuminate\Support\Facades\Route;

Route::post('/webhooks/midtrans/{tenant:slug}', MidtransWebhookController::class)
    ->middleware(['tenant.slug'])
    ->name('api.webhooks.midtrans');
