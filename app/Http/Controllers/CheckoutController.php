<?php

namespace App\Http\Controllers;

use App\Models\Agent;
use App\Models\Booking;
use App\Models\Package;
use App\Services\BookingService;
use Illuminate\Http\Request;

class CheckoutController extends Controller
{
    public function show(Request $request, Package $package)
    {
        abort_unless($package->is_active, 404);
        $agent = $this->resolveAgent($request->query('ref'));

        return view('public.checkout', compact('package', 'agent'));
    }

    public function store(Request $request, Package $package, BookingService $service)
    {
        abort_unless($package->is_active, 404);

        $data = $request->validate([
            'customer_name' => 'required|string|max:255',
            'customer_email' => 'required|email|max:255',
            'customer_phone' => 'nullable|string|max:30',
            'ref' => 'nullable|string|exists:agents,agent_code',
        ]);

        $agent = $this->resolveAgent($data['ref'] ?? null);
        $booking = $service->create($package, $data, $agent?->id);

        return redirect()->route('checkout.confirmation', $booking->booking_ref);
    }

    public function confirmation(string $ref)
    {
        $booking = Booking::where('booking_ref', $ref)->with('package', 'agent.user')->firstOrFail();

        return view('public.confirmation', compact('booking'));
    }

    private function resolveAgent(?string $code): ?Agent
    {
        return $code ? Agent::where('agent_code', $code)->with('user')->first() : null;
    }
}
