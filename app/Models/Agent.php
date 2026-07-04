<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Agent extends Model
{
    protected $fillable = [
        'user_id',
        'sponsor_id',
        'agent_code',
        'status',
        'kyc_status',
        'kyc_document',
        'kyc_note',
        'kyc_submitted_at',
    ];

    protected $casts = [
        'kyc_submitted_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function sponsor()
    {
        return $this->belongsTo(Agent::class, 'sponsor_id');
    }

    public function recruits()
    {
        return $this->hasMany(Agent::class, 'sponsor_id');
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
