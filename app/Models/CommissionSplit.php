<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CommissionSplit extends Model
{
    protected $fillable = [
        'commission_run_id', 'agent_id', 'beneficiary',
        'level', 'percent', 'amount', 'is_reversal',
    ];

    protected $casts = [
        'level' => 'integer',
        'percent' => 'decimal:2',
        'amount' => 'decimal:2',
        'is_reversal' => 'boolean',
    ];

    public function run()
    {
        return $this->belongsTo(CommissionRun::class, 'commission_run_id');
    }

    public function agent()
    {
        return $this->belongsTo(Agent::class);
    }
}
