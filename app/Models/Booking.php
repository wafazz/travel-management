<?php

namespace App\Models;

use App\Enums\BookingStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Booking extends Model
{
    protected $fillable = [
        'booking_ref', 'package_id', 'agent_id',
        'customer_name', 'customer_email', 'customer_phone',
        'amount', 'amount_paid', 'status', 'notes', 'paid_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'amount_paid' => 'decimal:2',
        'status' => BookingStatus::class,
        'paid_at' => 'datetime',
    ];

    public function balance(): float
    {
        return round((float) $this->amount - (float) $this->amount_paid, 2);
    }

    public function isFullyPaid(): bool
    {
        return $this->balance() <= 0;
    }

    protected static function booted(): void
    {
        static::creating(function (Booking $booking) {
            if (empty($booking->booking_ref)) {
                $booking->booking_ref = static::generateRef();
            }
        });
    }

    public static function generateRef(): string
    {
        do {
            $ref = 'BK-'.strtoupper(Str::random(8));
        } while (static::where('booking_ref', $ref)->exists());

        return $ref;
    }

    public function package()
    {
        return $this->belongsTo(Package::class);
    }

    public function agent()
    {
        return $this->belongsTo(Agent::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class)->latest('paid_at');
    }
}
