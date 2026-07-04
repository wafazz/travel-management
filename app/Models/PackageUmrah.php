<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PackageUmrah extends Model
{
    protected $table = 'package_umrah';

    protected $primaryKey = 'package_id';

    public $incrementing = false;

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'departure_date' => 'date',
        'return_date' => 'date',
    ];
}
