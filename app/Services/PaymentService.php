<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    public function __construct(private BookingService $bookings) {}

    private const PAYABLE = [BookingStatus::PendingPayment, BookingStatus::PartiallyPaid];

    /**
     * Record a (possibly partial) payment against a booking.
     * Accumulates toward the total; only when the balance clears does the booking
     * transition to Paid — which is the single point where the commission hook fires.
     */
    public function record(Booking $booking, array $data): Payment
    {
        if (! \in_array($booking->status, self::PAYABLE, true)) {
            throw ValidationException::withMessages([
                'amount' => "Cannot record a payment on a {$booking->status->label()} booking.",
            ]);
        }

        $amount = round((float) $data['amount'], 2);
        if ($amount <= 0) {
            throw ValidationException::withMessages(['amount' => 'Payment must be greater than zero.']);
        }
        if ($amount > $booking->balance()) {
            throw ValidationException::withMessages([
                'amount' => 'Payment exceeds the outstanding balance of RM '.number_format($booking->balance(), 2).'.',
            ]);
        }

        return DB::transaction(function () use ($booking, $data, $amount) {
            $payment = $booking->payments()->create([
                'amount' => $amount,
                'method' => $data['method'] ?? 'bank_transfer',
                'reference' => $data['reference'] ?? null,
                'note' => $data['note'] ?? null,
                'paid_at' => $data['paid_at'] ?? now(),
                'recorded_by' => Auth::id(),
            ]);

            // Recompute from the ledger of payments (single source of truth).
            $booking->amount_paid = (float) $booking->payments()->sum('amount');
            $booking->save();

            $target = $booking->isFullyPaid() ? BookingStatus::Paid : BookingStatus::PartiallyPaid;
            if ($booking->status !== $target) {
                $this->bookings->transition($booking, $target);
            }

            return $payment;
        });
    }
}
