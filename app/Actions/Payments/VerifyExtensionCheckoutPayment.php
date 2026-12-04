<?php

declare(strict_types=1);

namespace App\Actions\Payments;

use App\Contracts\PaymentGateway;
use App\Enums\PaymentPurpose;
use App\Enums\PaymentStatus;
use App\Models\ReservationExtension;
use App\Models\ReservationPayment;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class VerifyExtensionCheckoutPayment
{
    public function __construct(
        private readonly PaymentGateway $gateway,
        private readonly RecordCapturedPayment $capture,
    ) {}

    public function execute(
        ReservationExtension $extension,
        User $user,
        string $orderId,
        string $paymentId,
        string $signature,
    ): ReservationExtension {
        if ($extension->user_id !== $user->id) {
            throw ValidationException::withMessages([
                'extension' => 'You are not authorised to verify payment for this stay extension.',
            ]);
        }

        if (! preg_match('/^order_[A-Za-z0-9_]+$/D', $orderId)) {
            throw ValidationException::withMessages(['order_id' => 'Invalid payment order reference format.']);
        }

        if (! $this->gateway->verifyCheckoutSignature($orderId, $paymentId, $signature)) {
            throw ValidationException::withMessages([
                'signature' => 'Payment signature verification failed.',
            ]);
        }

        /** @var ReservationPayment|null $payment */
        $payment = $extension->payments()
            ->where('gateway', 'razorpay')
            ->where('payment_purpose', PaymentPurpose::StayExtension->value)
            ->where('gateway_order_id', $orderId)
            ->first();

        if ($payment === null) {
            throw ValidationException::withMessages([
                'order_id' => 'Invalid payment order reference for this stay extension.',
            ]);
        }

        if (! preg_match('/^pay_[A-Za-z0-9_]+$/D', $paymentId)) {
            throw ValidationException::withMessages(['payment' => 'Invalid gateway payment reference.']);
        }

        if ($payment->isCaptured()
            && $payment->gateway_payment_id === $paymentId
            && ($payment->status !== PaymentStatus::Captured || ! $extension->isAwaitingPayment())) {
            return $extension->fresh() ?? $extension;
        }

        $this->capture->execute($payment, $this->gateway->fetchPayment($paymentId), $paymentId);

        return $extension->fresh() ?? $extension;
    }
}
