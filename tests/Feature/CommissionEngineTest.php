<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Agent;
use App\Models\Booking;
use App\Models\CommissionLevel;
use App\Models\CommissionRun;
use App\Models\Package;
use App\Services\AgentRegistrationService;
use App\Services\BookingService;
use App\Services\CommissionService;
use Database\Seeders\RolesAndSettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommissionEngineTest extends TestCase
{
    use RefreshDatabase;

    private CommissionService $commission;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndSettingsSeeder::class); // roles + default levels 8/4/2 + settings
        $this->commission = app(CommissionService::class);
    }

    /** Build a downline chain; returns agents keyed by name (last = seller). */
    private function chain(array $names): array
    {
        $reg = app(AgentRegistrationService::class);
        $agents = [];
        $sponsor = null;
        foreach ($names as $n) {
            $sponsor = $reg->register(
                ['name' => $n, 'email' => strtolower($n).'@t.test', 'password' => 'password123'],
                $sponsor
            )->agent;
            $agents[$n] = $sponsor;
        }

        return $agents;
    }

    private function booking(Agent $seller, float $price, ?float $override = null): Booking
    {
        $pkg = Package::create([
            'type' => 'tour', 'name' => 'Test Pkg '.uniqid(), 'price' => $price,
            'is_active' => true, 'commission_override_pct' => $override,
        ]);

        return app(BookingService::class)->create($pkg, [
            'customer_name' => 'Cust', 'customer_email' => 'c@t.test',
        ], $seller->id);
    }

    public function test_cascade_pays_each_level_up_the_tree(): void
    {
        $a = $this->chain(['Atop', 'Bmid', 'Cseller']); // A->B->C, C sells
        $run = $this->commission->run($this->booking($a['Cseller'], 1000));

        $this->assertEquals(140.0, (float) $run->total); // 80 + 40 + 20
        $splits = $run->splits->keyBy('agent_id');
        $this->assertEquals(80.0, (float) $splits[$a['Cseller']->id]->amount); // L1 8%
        $this->assertEquals(40.0, (float) $splits[$a['Bmid']->id]->amount);    // L2 4%
        $this->assertEquals(20.0, (float) $splits[$a['Atop']->id]->amount);    // L3 2%
    }

    public function test_depth_is_dynamic_added_level_pays_deeper(): void
    {
        CommissionLevel::create(['level' => 4, 'percent' => 1, 'label' => 'L4']); // now 4 levels
        $a = $this->chain(['Atop', 'Bmid', 'Cmid', 'Dseller']); // 4-deep, all have an agent
        $run = $this->commission->run($this->booking($a['Dseller'], 1000));

        $this->assertEquals(150.0, (float) $run->total); // 8+4+2+1 = 15% of 1000
        $this->assertCount(4, $run->splits);
        $this->assertEquals(0, $run->splits->where('beneficiary', 'hq')->count());
    }

    public function test_orphan_levels_roll_up_to_hq(): void
    {
        $a = $this->chain(['Solo']); // root seller → levels 2 & 3 have no upline
        $run = $this->commission->run($this->booking($a['Solo'], 1000));

        $this->assertEquals(140.0, (float) $run->total);
        $this->assertEquals(80.0, (float) $run->splits->firstWhere('beneficiary', 'agent')->amount); // seller L1
        $hq = $run->splits->where('beneficiary', 'hq');
        $this->assertEquals(2, $hq->count());               // L2 + L3 orphaned
        $this->assertEquals(60.0, (float) $hq->sum('amount')); // 40 + 20 → HQ
    }

    public function test_package_override_replaces_seller_level_one_percent(): void
    {
        $a = $this->chain(['Aup', 'Bseller']);
        $run = $this->commission->run($this->booking($a['Bseller'], 1000, override: 10)); // L1 → 10%

        $splits = $run->splits->keyBy('agent_id');
        $this->assertEquals(100.0, (float) $splits[$a['Bseller']->id]->amount); // 10% override
        $this->assertEquals(40.0, (float) $splits[$a['Aup']->id]->amount);      // L2 still 4%
    }

    public function test_commit_is_idempotent(): void
    {
        $a = $this->chain(['Xx', 'Yseller']);
        $booking = $this->booking($a['Yseller'], 1000);

        $run1 = $this->commission->run($booking);
        $run2 = $this->commission->run($booking); // must not double-pay

        $this->assertEquals($run1->id, $run2->id);
        $this->assertEquals(1, CommissionRun::where('booking_id', $booking->id)->count());
        // Y (L1) + X (L2) + HQ orphan (L3) = 3 splits, and a second run must NOT double them.
        $this->assertEquals(3, $run1->fresh()->splits->count());
    }

    public function test_runs_land_pending_default_deny(): void
    {
        $a = $this->chain(['Zseller']);
        $run = $this->commission->run($this->booking($a['Zseller'], 500));
        $this->assertEquals('pending', $run->status);
    }

    public function test_reverse_writes_negative_splits_and_nets_to_zero(): void
    {
        $a = $this->chain(['Aa', 'Bb', 'Cc']);
        $booking = $this->booking($a['Cc'], 1000);
        $run = $this->commission->run($booking);

        $this->commission->reverse($booking);
        $run->refresh();

        $this->assertEquals('reversed', $run->status);
        $this->assertEquals(6, $run->splits->count());               // 3 original + 3 reversal
        $this->assertEquals(0.0, round($run->splits->sum('amount'), 2)); // nets to zero
    }

    public function test_promote_gate(): void
    {
        $a = $this->chain(['Pp']);
        $run = $this->commission->run($this->booking($a['Pp'], 300));

        $this->commission->promote($run, null);
        $this->assertEquals('promoted', $run->fresh()->status);

        $this->expectException(\RuntimeException::class);
        $this->commission->promote($run->fresh(), null); // can't promote twice
    }

    public function test_paid_booking_fires_commission_via_hook(): void
    {
        $a = $this->chain(['Hook']);
        $booking = $this->booking($a['Hook'], 1000);
        app(BookingService::class)->transition($booking, BookingStatus::Paid);

        $this->assertDatabaseHas('commission_runs', ['booking_id' => $booking->id, 'status' => 'pending']);
    }
}
