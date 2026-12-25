<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Payment;
use App\Models\Role;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = Payment::with(['booking', 'receipt']);

        if ($user->hasRole(Role::SUPER_ADMIN)) {
            // all
        } elseif ($user->customer) {
            $query->where('customer_id', $user->customer->id);
        } else {
            return $this->fail('Forbidden.', 403);
        }

        return $this->ok($query->latest()->paginate(15), 'Payments retrieved.');
    }

    public function show(Request $request, Payment $payment): JsonResponse
    {
        $user = $request->user();
        $allowed = $user->hasRole(Role::SUPER_ADMIN)
            || ($user->customer && $user->customer->id === $payment->customer_id);

        if (! $allowed) {
            return $this->fail('Forbidden.', 403);
        }

        return $this->ok($payment->load(['booking', 'transactions', 'receipt']), 'Payment retrieved.');
    }

    public function verifyRazorpay(Request $request, Payment $payment, PaymentService $service): JsonResponse
    {
        $user = $request->user();
        $allowed = $user->hasRole(Role::SUPER_ADMIN)
            || ($user->customer && $user->customer->id === $payment->customer_id);

        if (! $allowed) {
            return $this->fail('Forbidden.', 403);
        }

        $validated = $request->validate([
            'razorpay_order_id' => ['required', 'string'],
            'razorpay_payment_id' => ['required', 'string'],
            'razorpay_signature' => ['required', 'string'],
        ]);

        $verified = $service->verifyRazorpayPayment(
            $payment,
            $validated['razorpay_order_id'],
            $validated['razorpay_payment_id'],
            $validated['razorpay_signature']
        );

        return $this->ok($verified, 'Payment verified server-side.');
    }

    public function razorpayWebhook(Request $request, PaymentService $service): JsonResponse
    {
        $signature = (string) $request->header('X-Razorpay-Signature', '');
        $rawBody = $request->getContent();

        if (! $service->verifyRazorpayWebhookSignature($rawBody, $signature)) {
            return $this->fail('Invalid webhook signature.', 400);
        }

        return $this->ok(null, 'Webhook verified.');
    }
}
