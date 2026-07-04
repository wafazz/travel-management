<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PackageFlight extends Model
{
    protected $table = 'package_flight';

    protected $primaryKey = 'package_id';

    public $incrementing = false;

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'depart_at' => 'datetime',
        'return_at' => 'datetime',
    ];
}
