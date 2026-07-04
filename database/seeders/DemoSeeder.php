<?php

namespace Database\Seeders;

use App\Models\Package;
use App\Services\AgentRegistrationService;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    /**
     * Sample data for demos: a small agent chain + packages.
     * Run with: php artisan db:seed --class=DemoSeeder
     */
    public function run(): void
    {
        $reg = app(AgentRegistrationService::class);

        // Agent chain: Aisyah -> Bakri -> Chong (Chong sells, cascade pays up).
        $sponsor = null;
        foreach ([
            ['name' => 'Aisyah (Top)', 'email' => 'aisyah@demo.test'],
            ['name' => 'Bakri (Mid)', 'email' => 'bakri@demo.test'],
            ['name' => 'Chong (Seller)', 'email' => 'chong@demo.test'],
        ] as $row) {
            if (\App\Models\User::where('email', $row['email'])->exists()) {
                continue;
            }
            $sponsor = $reg->register($row + ['password' => 'password'], $sponsor)->agent;
        }

        $packages = [
            ['type' => 'umrah', 'name' => 'Umrah Ramadan 12D', 'price' => 11500, 'detail' => ['airline' => 'Saudia', 'nights' => 12]],
            ['type' => 'flight', 'name' => 'KUL–JED Return', 'price' => 2100, 'detail' => ['origin' => 'KUL', 'destination' => 'JED']],
            ['type' => 'hotel', 'name' => 'Makkah Hilton 5N', 'price' => 3200, 'detail' => ['hotel_name' => 'Makkah Hilton', 'star_rating' => 5]],
            ['type' => 'tour', 'name' => 'Istanbul 6D5N', 'price' => 4800, 'detail' => ['destination' => 'Istanbul', 'duration_days' => 6]],
        ];

        foreach ($packages as $p) {
            if (Package::where('name', $p['name'])->exists()) {
                continue;
            }
            $pkg = Package::create([
                'type' => $p['type'], 'name' => $p['name'], 'price' => $p['price'], 'is_active' => true,
                'description' => 'Demo '.$p['type'].' package.',
            ]);
            $pkg->{$p['type']}()->create($p['detail']);
        }
    }
}
