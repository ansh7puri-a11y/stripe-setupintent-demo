<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\BillingController;

Route::get('/', function () {
    return view('welcome');
});

// Redirects to Stripe-hosted card setup page
Route::get('/save-card', [BillingController::class, 'redirectToStripeHostedPage']);

// Stripe success & cancel callbacks
Route::get('/stripe-success', [BillingController::class, 'success']);
Route::get('/stripe-cancelled', [BillingController::class, 'cancelled']);

// Optional: API endpoint to create SetupIntents programmatically
Route::post('/setup-intent', [BillingController::class, 'createSetupIntent']);