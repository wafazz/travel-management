<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Package extends Model
{
    public const TYPES = ['umrah', 'flight', 'hotel', 'tour'];

    protected $fillable = [
        'type', 'name', 'slug', 'description', 'price',
        'image', 'commission_override_pct', 'is_active',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'commission_override_pct' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saving(function (Package $package) {
            if (empty($package->slug)) {
                $package->slug = static::uniqueSlug($package->name);
            }
        });
    }

    public static function uniqueSlug(string $name): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $i = 1;
        while (static::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function umrah()
    {
        return $this->hasOne(PackageUmrah::class);
    }

    public function flight()
    {
        return $this->hasOne(PackageFlight::class);
    }

    public function hotel()
    {
        return $this->hasOne(PackageHotel::class);
    }

    public function tour()
    {
        return $this->hasOne(PackageTour::class);
    }

    /**
     * Resolve the type-specific detail record.
     */
    public function details()
    {
        return match ($this->type) {
            'umrah' => $this->umrah,
            'flight' => $this->flight,
            'hotel' => $this->hotel,
            'tour' => $this->tour,
            default => null,
        };
    }

    public function detailRelation(): string
    {
        return $this->type;
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
