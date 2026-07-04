<?php

namespace App\Enums;

enum BookingStatus: string
{
    case Draft = 'draft';
    case PendingPayment = 'pending_payment';
    case PartiallyPaid = 'partially_paid';
    case Paid = 'paid';
    case Fulfilled = 'fulfilled';
    case Cancelled = 'cancelled';
    case Refunded = 'refunded';

    /**
     * Allow-list of valid next states. All transitions must pass through this.
     */
    public function allowedNext(): array
    {
        return match ($this) {
            self::Draft => [self::PendingPayment, self::Cancelled],
            self::PendingPayment => [self::PartiallyPaid, self::Paid, self::Cancelled],
            self::PartiallyPaid => [self::Paid, self::Cancelled],
            self::Paid => [self::Fulfilled, self::Refunded],
            self::Fulfilled => [self::Refunded],
            self::Cancelled, self::Refunded => [], // terminal
        };
    }

    public function canTransitionTo(BookingStatus $target): bool
    {
        return \in_array($target, $this->allowedNext(), true);
    }

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::PendingPayment => 'Pending Payment',
            self::PartiallyPaid => 'Partially Paid',
            self::Paid => 'Paid',
            self::Fulfilled => 'Fulfilled',
            self::Cancelled => 'Cancelled',
            self::Refunded => 'Refunded',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Draft => 'secondary',
            self::PendingPayment => 'warning',
            self::PartiallyPaid => 'info',
            self::Paid => 'success',
            self::Fulfilled => 'primary',
            self::Cancelled => 'dark',
            self::Refunded => 'danger',
        };
    }
}
