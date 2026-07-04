<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CommissionRun extends Model
{
    protected $fillable = [
        'booking_id', 'base_amount', 'total', 'status',
        'promoted_at', 'promoted_by', 'reversed_at',
    ];

    protected $casts = [
        'base_amount' => 'decimal:2',
        'total' => 'decimal:2',
        'promoted_at' => 'datetime',
        'reversed_at' => 'datetime',
    ];

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    public function splits()
    {
        return $this->hasMany(CommissionSplit::class);
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }
}
