<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Agent;
use App\Models\Booking;
use App\Models\Package;
use App\Services\AgentRegistrationService;
use App\Services\BookingService;
use App\Services\PaymentAttemptService;
use Database\Seeders\RolesAndSettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentAttemptTest extends TestCase
{
    use RefreshDatabase;

    private PaymentAttemptService $attempts;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndSettingsSeeder::class);
        $this->attempts = app(PaymentAttemptService::class);
    }

    private function booking(float $price): Booking
    {
        $seller = app(AgentRegistrationService::class)->register(
            ['name' => 'S'.uniqid(), 'email' => uniqid().'@t.test', 'password' => 'password123']
        )->agent;
        $pkg = Package::create(['type' => 'tour', 'name' => 'P'.uniqid(), 'price' => $price, 'is_active' => true]);

        return app(BookingService::class)->create($pkg, ['customer_name' => 'C', 'customer_email' => 'c@t.test'], $seller->id);
    }

    public function test_confirming_full_gateway_attempt_pays_booking(): void
    {
        $booking = $this->booking(1000);
        $attempt = $this->attempts->createGateway($booking, 1000, 'toyyibpay');

        $this->attempts->confirm($attempt);

        $booking->refresh();
        $this->assertEquals(BookingStatus::Paid, $booking->status);
        $this->assertEquals(1000.0, (float) $booking->amount_paid);
        $this->assertEquals('confirmed', $attempt->fresh()->status);
    }

    public function test_duplicate_callback_is_idempotent(): void
    {
        $booking = $this->booking(1000);
        $attempt = $this->attempts->createGateway($booking, 1000, 'toyyibpay');

        $this->attempts->confirm($attempt);
        $this->attempts->confirm($attempt->fresh()); // duplicate callback
        $this->attempts->confirm($attempt->fresh()); // and again

        $booking->refresh();
        $this->assertEquals(1000.0, (float) $booking->amount_paid); // NOT 3000
        $this->assertEquals(1, $booking->payments()->count());      // one real payment
    }

    public function test_partial_gateway_attempt_leaves_partially_paid(): void
    {
        $booking = $this->booking(1000);
        $this->attempts->confirm($this->attempts->createGateway($booking, 400, 'bayarcash'));

        $booking->refresh();
        $this->assertEquals(BookingStatus::PartiallyPaid, $booking->status);
        $this->assertEquals(600.0, $booking->balance());
    }

    public function test_manual_attempt_pending_until_verified(): void
    {
        $booking = $this->booking(1000);
        $attempt = $this->attempts->createManual($booking, 1000, 'TXN-1', null);

        $booking->refresh();
        $this->assertEquals(BookingStatus::PendingPayment, $booking->status); // not counted yet
        $this->assertEquals(0.0, (float) $booking->amount_paid);

        $this->attempts->confirm($attempt); // admin verifies
        $booking->refresh();
        $this->assertEquals(BookingStatus::Paid, $booking->status);
    }

    public function test_confirm_fails_when_amount_exceeds_balance(): void
    {
        $booking = $this->booking(1000);
        // Two overlapping full-amount attempts; second must fail (balance already cleared).
        $a1 = $this->attempts->createGateway($booking, 1000, 'toyyibpay');
        $a2 = $this->attempts->createGateway($booking, 1000, 'toyyibpay');

        $this->attempts->confirm($a1);
        $this->attempts->confirm($a2);

        $booking->refresh();
        $this->assertEquals(1000.0, (float) $booking->amount_paid); // not double-paid
        $this->assertEquals('failed', $a2->fresh()->status);
    }
}
