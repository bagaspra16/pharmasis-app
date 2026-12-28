<?php

use App\Http\Controllers\Api\SearchController;
use App\Http\Controllers\Api\AiController;
use Illuminate\Support\Facades\Route;

// Provider server-to-server endpoint: signed notification plus authoritative GET status.
Route::post('/billing/midtrans/webhook',[\App\Http\Controllers\Billing\LiveCheckoutController::class,'webhook'])
    ->name('billing.midtrans.webhook');

Route::prefix('v1')->group(function () {
    // Drug search
    Route::get('/search', [SearchController::class , 'search']);
    Route::get('/search/instant', [SearchController::class , 'instant']);

    // AI simplifier
    Route::post('/ai/simplify', [AiController::class , 'simplify'])->middleware(['web','active.account']);
    Route::post('/ai/humanize-drug', [AiController::class , 'humanizeDrug'])->middleware(['web','active.account']);

    // Interaction checker
    Route::post('/interactions/check', [\App\Http\Controllers\Api\InteractionController::class , 'check']);
});