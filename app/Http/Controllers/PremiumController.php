<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PremiumController extends Controller
{
     // Subscribe user to premium
    public function subscribe(Request $request)
    {
        $user = $request->user(); // Authenticated user

        // Example: handle mock payment
        $plan = $request->plan; // e.g., 'monthly', 'yearly'
        $amount = $plan === 'monthly' ? 500 : 5000;

        $payment = Payment::create([
            'user_id' => $user->id,
            'gateway' => 'mock',
            'amount' => $amount,
            'status' => 'success',
            'meta' => ['plan' => $plan]
        ]);

        // Update user premium status
        $user->is_premium = true;
        $user->premium_plan = $plan;
        $user->premium_expiry = $plan === 'monthly' ? now()->addMonth() : now()->addYear();
        $user->save();

        return response()->json(['message' => 'Subscribed successfully', 'premium_expiry' => $user->premium_expiry]);
    }

    // Check premium status
    public function status(Request $request)
    {
        $user = $request->user();
        return response()->json([
            'is_premium' => $user->isPremium(),
            'plan' => $user->premium_plan,
            'expiry' => $user->premium_expiry
        ]);
    }

     public function esewaCheckout(Request $request)
{
    Log::info($request);
    $user = $request->user();
    $plan = $request->plan ?? 'monthly';
    $amount = $plan === 'monthly' ? 10 : 50;

    $payment = Payment::create([
        'user_id' => $user->id,
        'gateway' => 'esewa',
        'amount' => $amount,
        'status' => 'pending',
        'meta' => ['plan' => $plan],
    ]);

    $merchant = env('ESEWA_MERCHANT_CODE', 'EPAYTEST');

    return response()->json([
        'payment_id' => $payment->id,
        'amount'     => $amount,
        'merchant'   => $merchant
    ]);
}
     // eSewa payment verification
// Verify eSewa payment
   public function esewaVerify(Request $request)
{
    $oid   = $request->input('oid'); // Payment ID from app
    $amount = $request->input('amt');
    $refId = $request->input('rid');

    Log::info('eSewa Verify Request', compact('oid','amount','refId'));

    $payment = Payment::find($oid);

    if (!$payment) {
        Log::error('Payment not found', ['oid' => $oid]);
        return response()->json(['message' => 'Payment not found'], 404);
    }

    if (!$refId) {
        $refId = 'SANDBOX_' . time();
    }

    $merchant = env('ESEWA_MERCHANT_CODE', 'EPAYTEST');

    if (app()->environment('production')) {
        $url = 'https://esewa.com.np/epay/transrec';
        $response = Http::asForm()->post($url, [
            'amt' => $amount,
            'scd' => $merchant,
            'rid' => $refId,
            'pid' => $payment->id,
        ]);

        $body = $response->body();
        Log::info('eSewa Transrec Response', ['body' => $body]);

        if (strpos($body, 'Success') === false) {
            $payment->status = 'failed';
            $payment->save();
            return response()->json(['message' => 'Payment failed'], 400);
        }
    }

    // Mark success in sandbox or production after transrec success
    $payment->status = 'success';
    $payment->transaction_id = $refId;
    $payment->save();

    $user = $payment->user;
    $plan = $payment->meta['plan'];
    $user->is_premium = true;
    $user->premium_plan = $plan;
    $user->premium_expiry = $plan === 'monthly' ? now()->addMonth() : now()->addYear();
    $user->save();

    Log::info('Payment verified', ['payment_id' => $payment->id, 'refId' => $refId]);

    return response()->json([
        'message' => 'Payment successful',
        'expiry'  => $user->premium_expiry
    ]);
}


}
