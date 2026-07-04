<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PackageTour extends Model
{
    protected $table = 'package_tour';

    protected $primaryKey = 'package_id';

    public $incrementing = false;

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
    ];
}
