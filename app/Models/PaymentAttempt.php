<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentAttempt extends Model
{
    protected $fillable = [
        'booking_id', 'amount', 'channel', 'status',
        'reference', 'proof_path', 'payload', 'confirmed_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'payload' => 'array',
        'confirmed_at' => 'datetime',
    ];

    public const CHANNELS = ['manual_bank', 'toyyibpay', 'bayarcash'];

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }
}
