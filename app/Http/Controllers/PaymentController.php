<?php

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\PaymentAttempt;
use App\Services\PaymentAttemptService;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    private const PAYABLE = [BookingStatus::PendingPayment, BookingStatus::PartiallyPaid];

    private function payableBooking(string $ref): Booking
    {
        $booking = Booking::where('booking_ref', $ref)->firstOrFail();
        abort_unless(\in_array($booking->status, self::PAYABLE, true), 404, 'This booking is not payable.');

        return $booking;
    }

    public function pay(string $ref)
    {
        $booking = $this->payableBooking($ref);

        return view('public.pay', ['booking' => $booking, 'channels' => PaymentAttempt::CHANNELS]);
    }

    public function manual(Request $request, string $ref, PaymentAttemptService $service)
    {
        $booking = $this->payableBooking($ref);
        $data = $request->validate([
            'amount' => 'required|numeric|min:0.01|max:'.$booking->balance(),
            'reference' => 'nullable|string|max:255',
            'proof' => 'required|file|mimes:jpg,jpeg,png,pdf|max:4096',
        ]);

        $service->createManual($booking, (float) $data['amount'], $data['reference'] ?? null, $request->file('proof'));

        return redirect()->route('checkout.confirmation', $booking->booking_ref)
            ->with('status', 'Bank transfer uploaded — awaiting verification.');
    }

    public function online(Request $request, string $ref, PaymentAttemptService $service)
    {
        $booking = $this->payableBooking($ref);
        $data = $request->validate([
            'amount' => 'required|numeric|min:0.01|max:'.$booking->balance(),
            'channel' => 'required|in:toyyibpay,bayarcash',
        ]);

        $attempt = $service->createGateway($booking, (float) $data['amount'], $data['channel']);

        // Real gateways redirect to the provider; the stub simulates the bank page.
        return redirect()->route('pay.stub', $attempt);
    }

    /** Simulated bank/gateway page (stub only). */
    public function stub(PaymentAttempt $attempt)
    {
        abort_unless($attempt->isPending(), 404);

        return view('public.pay_stub', compact('attempt'));
    }

    /**
     * Gateway callback. IDEMPOTENT via PaymentAttemptService::confirm() —
     * duplicate callbacks land on a non-pending attempt and no-op.
     */
    public function callback(Request $request, PaymentAttempt $attempt, PaymentAttemptService $service)
    {
        $result = $request->input('result', 'success');

        if ($result === 'success') {
            $service->confirm($attempt, ['gateway' => $attempt->channel, 'ref' => $attempt->reference]);
            $msg = 'Payment successful.';
        } else {
            if ($attempt->isPending()) {
                $attempt->update(['status' => 'failed']);
            }
            $msg = 'Payment failed or cancelled.';
        }

        return redirect()->route('checkout.confirmation', $attempt->booking->booking_ref)->with('status', $msg);
    }
}
