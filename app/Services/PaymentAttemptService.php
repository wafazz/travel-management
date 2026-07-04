<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\PaymentAttempt;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PaymentAttemptService
{
    private const METHOD_MAP = [
        'manual_bank' => 'bank_transfer',
        'toyyibpay' => 'online',
        'bayarcash' => 'online',
    ];

    public function __construct(private PaymentService $payments) {}

    /** Bank-transfer upload — lands pending, awaiting admin verification. */
    public function createManual(Booking $booking, float $amount, ?string $reference, ?UploadedFile $proof): PaymentAttempt
    {
        return PaymentAttempt::create([
            'booking_id' => $booking->id,
            'amount' => $amount,
            'channel' => 'manual_bank',
            'status' => 'pending',
            'reference' => $reference,
            'proof_path' => $proof?->store('proofs', 'public'),
        ]);
    }

    /** Gateway session — generates a bill reference (stubbed) and lands pending. */
    public function createGateway(Booking $booking, float $amount, string $channel): PaymentAttempt
    {
        return PaymentAttempt::create([
            'booking_id' => $booking->id,
            'amount' => $amount,
            'channel' => $channel,
            'status' => 'pending',
            'reference' => strtoupper(Str::of($channel)->substr(0, 3)).'-'.strtoupper(Str::random(10)),
        ]);
    }

    /**
     * Confirm an attempt → record a real payment. IDEMPOTENT: a non-pending
     * attempt is a no-op, so duplicate gateway callbacks can't double-pay.
     */
    public function confirm(PaymentAttempt $attempt, array $payload = []): PaymentAttempt
    {
        if (! $attempt->isPending()) {
            return $attempt; // already processed — safe on repeat callbacks
        }

        return DB::transaction(function () use ($attempt, $payload) {
            $booking = $attempt->booking()->lockForUpdate()->first();

            // Balance may have moved since the attempt was created; cap and guard.
            if ($attempt->amount > $booking->balance() || $booking->balance() <= 0) {
                $attempt->update(['status' => 'failed', 'payload' => $payload]);

                return $attempt;
            }

            $this->payments->record($booking, [
                'amount' => (float) $attempt->amount,
                'method' => self::METHOD_MAP[$attempt->channel] ?? 'online',
                'reference' => $attempt->reference,
                'note' => 'Via '.$attempt->channel,
            ]);

            $attempt->update([
                'status' => 'confirmed',
                'confirmed_at' => now(),
                'payload' => $payload,
            ]);

            return $attempt;
        });
    }

    public function reject(PaymentAttempt $attempt): PaymentAttempt
    {
        if ($attempt->isPending()) {
            $attempt->update(['status' => 'rejected']);
        }

        return $attempt;
    }
}
