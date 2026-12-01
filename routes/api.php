<?php

use App\Http\Controllers\StoreWebhookController;
use Illuminate\Support\Facades\Route;

Route::post('/webhooks/{bank}/{user}', StoreWebhookController::class)->name('webhooks.store');
