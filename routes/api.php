<?php

use App\Http\Controllers\Api\WebhookController;
use Illuminate\Support\Facades\Route;

Route::post('/webhooks/git', [WebhookController::class, 'handleGit'])->name('api.webhooks.git');
Route::post('/errors', [WebhookController::class, 'receiveError'])->name('api.errors.store');
Route::post('/webhooks/errors', [WebhookController::class, 'receiveError'])->name('api.webhooks.errors');
