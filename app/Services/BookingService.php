<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Package;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class BookingService
{
    /**
     * Create a booking from a package + customer details, attributed to a referring agent.
     */
    public function create(Package $package, array $customer, ?int $agentId = null): Booking
    {
        $booking = Booking::create([
            'package_id' => $package->id,
            'agent_id' => $agentId,
            'customer_name' => $customer['customer_name'],
            'customer_email' => $customer['customer_email'],
            'customer_phone' => $customer['customer_phone'] ?? null,
            'amount' => $package->price,
            'status' => BookingStatus::PendingPayment,
        ]);

        $agentUser = $booking->agent?->user;
        $agentUser?->notify(new \App\Notifications\NewBookingNotification($booking));

        return $booking;
    }

    /**
     * The ONLY legitimate way to change a booking's status.
     * Enforces the allow-list and fires side-effect hooks.
     */
    public function transition(Booking $booking, BookingStatus $to): Booking
    {
        $from = $booking->status;

        if (! $from->canTransitionTo($to)) {
            throw new RuntimeException("Illegal booking transition: {$from->value} → {$to->value}");
        }

        return DB::transaction(function () use ($booking, $from, $to) {
            $booking->status = $to;
            if ($to === BookingStatus::Paid) {
                $booking->paid_at = now();
            }
            $booking->save();

            $this->fireHooks($booking, $from, $to);

            return $booking;
        });
    }

    private function fireHooks(Booking $booking, BookingStatus $from, BookingStatus $to): void
    {
        // Phase 5 wires the commission engine here:
        //   Paid     -> CommissionService::calculate() + commit() (dynamic-depth cascade)
        //   Refunded -> CommissionService::reverse()
        // Notifications (Phase 8) also hang off these transitions.
        match ($to) {
            BookingStatus::Paid => $this->onPaid($booking),
            BookingStatus::Refunded => $this->onRefunded($booking),
            default => null,
        };
    }

    private function onPaid(Booking $booking): void
    {
        app(CommissionService::class)->run($booking);
    }

    private function onRefunded(Booking $booking): void
    {
        app(CommissionService::class)->reverse($booking);
    }
}
