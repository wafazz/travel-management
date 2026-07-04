<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\BookingService;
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
        $booking->load('package', 'agent.user');

        return view('admin.bookings.show', compact('booking'));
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
