<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CommissionLevel extends Model
{
    protected $fillable = ['level', 'percent', 'label'];

    protected $casts = [
        'level' => 'integer',
        'percent' => 'decimal:2',
    ];

    /**
     * Ordered levels (level 1 first). The count defines the cascade depth.
     */
    public static function ordered()
    {
        return static::orderBy('level')->get();
    }
}
