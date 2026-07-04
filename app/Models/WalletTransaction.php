<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WalletTransaction extends Model
{
    protected $fillable = [
        'agent_id', 'type', 'pending_delta', 'available_delta',
        'pending_after', 'available_after', 'reference_type', 'reference_id',
        'mature_at', 'matured', 'description',
    ];

    protected $casts = [
        'pending_delta' => 'decimal:2',
        'available_delta' => 'decimal:2',
        'pending_after' => 'decimal:2',
        'available_after' => 'decimal:2',
        'mature_at' => 'datetime',
        'matured' => 'boolean',
    ];

    public function agent()
    {
        return $this->belongsTo(Agent::class);
    }
}
