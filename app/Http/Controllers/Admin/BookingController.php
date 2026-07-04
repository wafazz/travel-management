<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\PaymentAttempt;
use App\Services\BookingService;
use App\Services\PaymentAttemptService;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use RuntimeException;

class BookingController extends Controller
{
    public function index()
    {
        $bookings = Booking::with('package', 'agent.user')->latest()->get();

        return view('admin.bookings.index', compact('bookings'));
    }

    public function show(Booking $booking)
    {
        $booking->load('package', 'agent.user', 'payments.recorder');
        $attempts = PaymentAttempt::where('booking_id', $booking->id)->latest()->get();

        return view('admin.bookings.show', [
            'booking' => $booking,
            'methods' => Payment::METHODS,
            'attempts' => $attempts,
        ]);
    }

    public function verifyAttempt(PaymentAttempt $attempt, PaymentAttemptService $service)
    {
        $service->confirm($attempt, ['verified_by_admin' => true]);

        return back()->with('status', "Attempt #{$attempt->id} verified.");
    }

    public function rejectAttempt(PaymentAttempt $attempt, PaymentAttemptService $service)
    {
        $service->reject($attempt);

        return back()->with('status', "Attempt #{$attempt->id} rejected.");
    }

    public function receipt(Booking $booking)
    {
        $booking->load('package', 'agent.user', 'payments');

        return \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.receipt', compact('booking'))
            ->download('receipt-'.$booking->booking_ref.'.pdf');
    }

    public function recordPayment(Request $request, Booking $booking, PaymentService $service)
    {
        $data = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'method' => 'required|in:'.implode(',', Payment::METHODS),
            'reference' => 'nullable|string|max:255',
            'note' => 'nullable|string|max:1000',
            'paid_at' => 'nullable|date',
        ]);

        $service->record($booking, $data);

        return back()->with('status', 'Payment recorded. Balance: RM '.number_format($booking->fresh()->balance(), 2));
    }

    public function transition(Request $request, Booking $booking, BookingService $service)
    {
        $data = $request->validate([
            'status' => 'required|string',
        ]);

        $target = BookingStatus::tryFrom($data['status']);
        if (! $target) {
            return back()->withErrors(['status' => 'Unknown status.']);
        }

        try {
            $service->transition($booking, $target);
        } catch (RuntimeException $e) {
            return back()->withErrors(['status' => $e->getMessage()]);
        }

        return back()->with('status', "Booking {$booking->booking_ref} → {$target->label()}.");
    }
}
