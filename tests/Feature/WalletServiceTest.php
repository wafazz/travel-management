<?php

namespace Tests\Feature;

use App\Models\Agent;
use App\Models\Booking;
use App\Models\Package;
use App\Models\Withdrawal;
use App\Services\AgentRegistrationService;
use App\Services\BookingService;
use App\Services\CommissionService;
use App\Services\WalletService;
use Database\Seeders\RolesAndSettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class WalletServiceTest extends TestCase
{
    use RefreshDatabase;

    private WalletService $wallet;

    private CommissionService $commission;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndSettingsSeeder::class);
        $this->wallet = app(WalletService::class);
        $this->commission = app(CommissionService::class);
    }

    private function seller(string $name = 'Seller'): Agent
    {
        return app(AgentRegistrationService::class)->register(
            ['name' => $name, 'email' => strtolower($name).'@t.test', 'password' => 'password123']
        )->agent;
    }

    private function paidBooking(Agent $seller, float $price): Booking
    {
        $pkg = Package::create(['type' => 'tour', 'name' => 'P'.uniqid(), 'price' => $price, 'is_active' => true]);

        return app(BookingService::class)->create($pkg, ['customer_name' => 'C', 'customer_email' => 'c@t.test'], $seller->id);
    }

    public function test_promote_credits_pending_bucket(): void
    {
        $seller = $this->seller(); // solo → L1 to seller, L2/L3 to HQ
        $run = $this->commission->run($this->paidBooking($seller, 1000));
        $this->commission->promote($run, null);

        // L1 = 8% of 1000 = 80 to seller pending, 0 available (still on hold).
        $this->assertEquals([80.0, 0.0], $this->wallet->balances($seller->id));
        // HQ gets orphan L2+L3 = 40+20 = 60 pending.
        $this->assertEquals([60.0, 0.0], $this->wallet->balances(null));
    }

    public function test_holds_mature_to_available(): void
    {
        $seller = $this->seller();
        $run = $this->commission->run($this->paidBooking($seller, 1000));
        $this->commission->promote($run, null);

        // Fast-forward past the 30-day hold.
        $this->travel(31)->days();
        $matured = $this->wallet->matureHolds();

        $this->assertGreaterThanOrEqual(1, $matured);
        $this->assertEquals([0.0, 80.0], $this->wallet->balances($seller->id)); // pending → available
    }

    public function test_promote_is_idempotent_no_double_credit(): void
    {
        $seller = $this->seller();
        $run = $this->commission->run($this->paidBooking($seller, 1000));
        $this->commission->promote($run, null);
        // Re-crediting the same run must not add funds again.
        $this->wallet->creditRun($run->fresh());

        $this->assertEquals([80.0, 0.0], $this->wallet->balances($seller->id));
    }

    public function test_withdrawal_requires_approved_kyc(): void
    {
        $seller = $this->seller();
        $seller->update(['kyc_status' => 'unverified']);

        $this->expectException(ValidationException::class);
        $this->wallet->requestWithdrawal($seller, ['amount' => 10]);
    }

    public function test_withdrawal_reserves_available_and_blocks_overdraw(): void
    {
        $seller = $this->seller();
        $seller->update(['kyc_status' => 'approved']);
        $run = $this->commission->run($this->paidBooking($seller, 1000));
        $this->commission->promote($run, null);
        $this->travel(31)->days();
        $this->wallet->matureHolds(); // 80 available

        $this->wallet->requestWithdrawal($seller, ['amount' => 50]);
        $this->assertEquals(30.0, $this->wallet->available($seller->id)); // reserved

        $this->expectException(ValidationException::class);
        $this->wallet->requestWithdrawal($seller, ['amount' => 100]); // > 30 remaining
    }

    public function test_reject_refunds_reserved_amount(): void
    {
        $seller = $this->seller();
        $seller->update(['kyc_status' => 'approved']);
        $run = $this->commission->run($this->paidBooking($seller, 1000));
        $this->commission->promote($run, null);
        $this->travel(31)->days();
        $this->wallet->matureHolds();

        $w = $this->wallet->requestWithdrawal($seller, ['amount' => 50]);
        $this->assertEquals(30.0, $this->wallet->available($seller->id));

        $this->wallet->rejectWithdrawal($w, null);
        $this->assertEquals(80.0, $this->wallet->available($seller->id)); // refunded
        $this->assertEquals('rejected', $w->fresh()->status);
    }

    public function test_reverse_after_promote_claws_back(): void
    {
        $seller = $this->seller();
        $booking = $this->paidBooking($seller, 1000);
        $run = $this->commission->run($booking);
        $this->commission->promote($run, null);
        $this->assertEquals(80.0, $this->wallet->pending($seller->id));

        $this->commission->reverse($booking);
        $this->assertEquals(0.0, $this->wallet->pending($seller->id)); // clawed back
    }
}
