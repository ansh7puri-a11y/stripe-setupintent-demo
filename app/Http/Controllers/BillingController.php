<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Stripe\Stripe;
use Stripe\Checkout\Session as CheckoutSession;
use Stripe\SetupIntent;
use Stripe\PaymentIntent;

class BillingController extends Controller
{
    /**
     * Step 1: Send user to Stripe-hosted page to SAVE a payment method.
     */
    public function savePaymentMethod(Request $request)
    {
        Stripe::setApiKey(env('STRIPE_SECRET'));

        // Optional debug log to confirm env is loading correctly
        \Log::info('Stripe secret (first 6 chars): ' . substr((string) env('STRIPE_SECRET'), 0, 6));

        $session = CheckoutSession::create([
            'mode' => 'setup',
            'payment_method_types' => ['card', 'au_becs_debit'], // card + AU direct debit
            'customer_email' => 'test-student@example.com',      // later: use $request->user()->email
            'billing_address_collection' => 'required',
            'locale' => 'auto',
            'success_url' => url('/stripe-success?session_id={CHECKOUT_SESSION_ID}'),
            'cancel_url'  => url('/stripe-cancelled'),
        ]);

        return redirect($session->url);
    }

    /**
     * Step 2: User returns from Stripe after successfully saving a payment method.
     * Here we grab the customer + payment_method from Stripe.
     */
    public function success(Request $request)
    {
        Stripe::setApiKey(env('STRIPE_SECRET'));

        $sessionId = $request->query('session_id');

        if (!$sessionId) {
            return 'Missing session_id';
        }

        $session = CheckoutSession::retrieve($sessionId);

        $customerId    = $session->customer;       // 'cus_...'
        $setupIntentId = $session->setup_intent;   // 'seti_...'

        $setupIntent = SetupIntent::retrieve($setupIntentId);
        $paymentMethodId = $setupIntent->payment_method; // 'pm_...'

        // Later: store these on your user in the DB

        return response()->json([
            'message'           => 'Stripe setup completed successfully!',
            'customer_id'       => $customerId,
            'setup_intent_id'   => $setupIntentId,
            'payment_method_id' => $paymentMethodId,
        ]);
    }

    /**
     * Cancelled flow.
     */
    public function cancelled(Request $request)
    {
        return 'Stripe setup was cancelled.';
    }

    /**
     * Step 3: Example of charging later using dynamic amount from your portal.
     */
    public function chargeExample(Request $request)
    {
        Stripe::setApiKey(env('STRIPE_SECRET'));

        $customerId      = $request->input('customer_id');
        $paymentMethodId = $request->input('payment_method_id');
        $amountInDollars = $request->input('amount'); // e.g. 150.00

        if (!$customerId || !$paymentMethodId || !$amountInDollars) {
            return response()->json(['error' => 'Missing parameters'], 422);
        }

        $amountInCents = (int) round($amountInDollars * 100);

        $paymentIntent = PaymentIntent::create([
            'amount'        => $amountInCents,
            'currency'      => 'aud',
            'customer'      => $customerId,
            'payment_method'=> $paymentMethodId,
            'off_session'   => true,
            'confirm'       => true,
        ]);

        return response()->json([
            'message'        => 'Charge created',
            'payment_intent' => $paymentIntent->id,
            'status'         => $paymentIntent->status,
        ]);
    }
}