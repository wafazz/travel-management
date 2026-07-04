<?php

namespace Database\Seeders;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolesAndSettingsSeeder extends Seeder
{
    public function run(): void
    {
        app()['cache']->forget('spatie.permission.cache');

        $permissions = [
            'agents.manage',
            'packages.manage',
            'bookings.manage',
            'commission.view',
            'commission.adjust',   // gate: promote/reverse commission runs
            'withdrawals.manage',
            'settings.manage',
            'roles.manage',
        ];

        foreach ($permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm]);
        }

        $superAdmin = Role::firstOrCreate(['name' => 'super_admin']);
        $superAdmin->syncPermissions(Permission::all());

        $admin = Role::firstOrCreate(['name' => 'admin']);
        $admin->syncPermissions([
            'agents.manage', 'packages.manage', 'bookings.manage',
            'commission.view', 'withdrawals.manage',
        ]);

        Role::firstOrCreate(['name' => 'agent']);
        Role::firstOrCreate(['name' => 'customer']);

        // Dynamic-layer settings (P2-02, pulled forward for the depth cap in P1-08).
        Setting::set('agent_max_depth', '6');           // recruitment depth cap (0 = unlimited)
        Setting::set('hold_days', '30');                // wallet pending -> available
        Setting::set('orphan_commission', 'hq');        // D7: unpaid layers -> HQ wallet
        Setting::set('kyc_required_for', 'withdrawal'); // D9

        // First super admin.
        $user = User::firstOrCreate(
            ['email' => 'admin@travelms.test'],
            ['name' => 'Super Admin', 'password' => Hash::make('password')]
        );
        $user->assignRole('super_admin');
    }
}
