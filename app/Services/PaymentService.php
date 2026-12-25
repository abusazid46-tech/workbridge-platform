<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Payment;
use App\Models\PaymentTransaction;
use App\Models\Receipt;
use App\Models\User;
use App\Models\WorkerEarning;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    public function __construct(
        private NotificationService $notifications
    ) {}

    public function recordManualPayment(Payment $payment, User $admin, string $referenceNote, ?string $externalRef = null): Payment
    {
        return DB::transaction(function () use ($payment, $admin, $referenceNote, $externalRef) {
            $locked = Payment::where('id', $payment->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === Payment::STATUS_PAID) {
                throw ValidationException::withMessages(['payment' => 'This payment is already marked as paid.']);
            }

            PaymentTransaction::create([
                'payment_id' => $locked->id,
                'gateway' => Payment::MODE_MANUAL_OFFLINE,
                'gateway_order_id' => $locked->payment_reference,
                'gateway_payment_id' => $externalRef ?: ('OFFLINE-' . strtoupper(Str::random(8))),
                'amount' => $locked->amount,
                'currency' => $locked->currency,
                'status' => 'captured',
                'payload_json' => ['note' => $referenceNote, 'recorded_by' => $admin->id],
                'verified_server_side' => true,
            ]);

            $locked->update([
                'payment_mode' => Payment::MODE_MANUAL_OFFLINE,
                'status' => Payment::STATUS_PAID,
                'paid_at' => now(),
                'notes' => $referenceNote,
            ]);

            $this->issueReceipt($locked);

            WorkerEarning::where('service_booking_id', $locked->service_booking_id)
                ->update(['payment_id' => $locked->id]);

            AuditLog::record('payment.manual_verified', $locked, null, ['status' => Payment::STATUS_PAID], $admin->id);

            return $locked->fresh(['receipt', 'transactions']);
        });
    }

    public function verifyRazorpayPayment(Payment $payment, string $orderId, string $paymentId, string $signature): Payment
    {
        $secret = (string) config('services.razorpay.key_secret');
        if ($secret === '') {
            throw ValidationException::withMessages([
                'gateway' => 'Online payment gateway credentials are not configured. Use manual/offline payment verification.',
            ]);
        }

        $expectedSignature = hash_hmac('sha256', $orderId . '|' . $paymentId, $secret);
        if (! hash_equals($expectedSignature, $signature)) {
            PaymentTransaction::create([
                'payment_id' => $payment->id,
                'gateway' => Payment::MODE_RAZORPAY,
                'gateway_order_id' => $orderId,
                'gateway_payment_id' => $paymentId,
                'gateway_signature' => $signature,
                'amount' => $payment->amount,
                'currency' => $payment->currency,
                'status' => 'signature_mismatch',
                'verified_server_side' => false,
            ]);

            throw ValidationException::withMessages([
                'signature' => 'Payment signature verification failed.',
            ]);
        }

        return DB::transaction(function () use ($payment, $orderId, $paymentId, $signature) {
            $locked = Payment::where('id', $payment->id)->lockForUpdate()->firstOrFail();

            PaymentTransaction::create([
                'payment_id' => $locked->id,
                'gateway' => Payment::MODE_RAZORPAY,
                'gateway_order_id' => $orderId,
                'gateway_payment_id' => $paymentId,
                'gateway_signature' => $signature,
                'amount' => $locked->amount,
                'currency' => $locked->currency,
                'status' => 'captured',
                'verified_server_side' => true,
            ]);

            $locked->update([
                'payment_mode' => Payment::MODE_RAZORPAY,
                'status' => Payment::STATUS_PAID,
                'paid_at' => now(),
            ]);

            $this->issueReceipt($locked);

            return $locked->fresh(['receipt', 'transactions']);
        });
    }

    public function verifyRazorpayWebhookSignature(string $rawBody, string $signature): bool
    {
        $webhookSecret = (string) config('services.razorpay.webhook_secret');
        if ($webhookSecret === '' || $signature === '') {
            return false;
        }

        $expected = hash_hmac('sha256', $rawBody, $webhookSecret);

        return hash_equals($expected, $signature);
    }

    public function markRefunded(Payment $payment, User $admin, string $reason): Payment
    {
        return DB::transaction(function () use ($payment, $admin, $reason) {
            $locked = Payment::where('id', $payment->id)->lockForUpdate()->firstOrFail();

            $locked->update([
                'status' => Payment::STATUS_REFUNDED,
                'refunded_at' => now(),
                'refund_reason' => $reason,
            ]);

            PaymentTransaction::create([
                'payment_id' => $locked->id,
                'gateway' => $locked->payment_mode,
                'gateway_order_id' => $locked->payment_reference,
                'amount' => $locked->amount,
                'currency' => $locked->currency,
                'status' => 'refunded',
                'payload_json' => ['reason' => $reason, 'refunded_by' => $admin->id],
                'verified_server_side' => true,
            ]);

            AuditLog::record('payment.refunded', $locked, null, ['status' => Payment::STATUS_REFUNDED, 'reason' => $reason], $admin->id);

            return $locked->fresh();
        });
    }

    private function issueReceipt(Payment $payment): Receipt
    {
        return Receipt::firstOrCreate(
            ['payment_id' => $payment->id],
            [
                'receipt_number' => 'RCP-' . now()->format('Ymd') . '-' . strtoupper(Str::random(5)),
                'issued_to_user_id' => $payment->customer->user_id,
                'amount' => $payment->amount,
                'currency' => $payment->currency,
                'issued_at' => now(),
                'meta_json' => [
                    'booking_code' => $payment->booking->booking_code,
                    'payment_reference' => $payment->payment_reference,
                    'service_charge' => $payment->service_charge,
                    'booking_fee' => $payment->booking_fee,
                ],
            ]
        );
    }
}
