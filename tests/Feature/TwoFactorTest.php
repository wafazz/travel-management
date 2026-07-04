<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndSettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class TwoFactorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndSettingsSeeder::class);
    }

    private function admin(): User
    {
        return User::where('email', 'admin@travelms.test')->first();
    }

    public function test_user_without_2fa_reaches_dashboard(): void
    {
        $this->actingAs($this->admin())
            ->get('/admin/dashboard')
            ->assertOk();
    }

    public function test_user_with_2fa_is_challenged_before_admin(): void
    {
        $user = $this->admin();
        $user->update(['two_factor_secret' => (new Google2FA)->generateSecretKey(), 'two_factor_confirmed_at' => now()]);

        $this->actingAs($user)
            ->get('/admin/dashboard')
            ->assertRedirect(route('2fa.challenge'));
    }

    public function test_valid_totp_code_passes_the_challenge(): void
    {
        $engine = new Google2FA;
        $secret = $engine->generateSecretKey();
        $user = $this->admin();
        $user->update(['two_factor_secret' => $secret, 'two_factor_confirmed_at' => now()]);

        $code = $engine->getCurrentOtp($secret);

        $this->actingAs($user)
            ->post(route('2fa.verify'), ['code' => $code])
            ->assertRedirect(route('admin.dashboard'));

        // Now the gate lets them through.
        $this->get('/admin/dashboard')->assertOk();
    }

    public function test_invalid_code_is_rejected(): void
    {
        $user = $this->admin();
        $user->update(['two_factor_secret' => (new Google2FA)->generateSecretKey(), 'two_factor_confirmed_at' => now()]);

        $this->actingAs($user)
            ->from(route('2fa.challenge'))
            ->post(route('2fa.verify'), ['code' => '000000'])
            ->assertRedirect(route('2fa.challenge'))
            ->assertSessionHasErrors('code');
    }
}
