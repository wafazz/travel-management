<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Agent;
use App\Models\Booking;
use App\Models\CommissionRun;
use App\Models\CommissionSplit;
use App\Models\Payment;
use App\Services\WalletService;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(WalletService $wallet)
    {
        $user = auth()->user();

        // Agents without HQ roles get their personal dashboard.
        if ($user->hasRole('agent') && ! $user->hasAnyRole(['super_admin', 'admin'])) {
            return $this->agentDashboard($user, $wallet);
        }

        $stats = [
            'agents' => Agent::where('status', 'active')->count(),
            'bookings' => Booking::count(),
            'sales' => (float) Booking::sum('amount_paid'),
            'pending_commission' => (float) CommissionRun::where('status', 'pending')->sum('total'),
        ];

        [$labels, $values] = $this->salesSeries();

        return view('admin.dashboard', compact('stats', 'labels', 'values'));
    }

    private function agentDashboard($user, WalletService $wallet)
    {
        $agent = $user->agent;
        [$pending, $available] = $agent ? $wallet->balances($agent->id) : [0, 0];

        $stats = [
            'my_sales' => $agent ? (float) Booking::where('agent_id', $agent->id)->sum('amount_paid') : 0,
            'my_bookings' => $agent ? Booking::where('agent_id', $agent->id)->count() : 0,
            'downline' => $agent ? DB::table('agent_tree')->where('ancestor_id', $agent->id)->where('depth', '>', 0)->count() : 0,
            'earned' => $agent ? (float) CommissionSplit::where('agent_id', $agent->id)->sum('amount') : 0,
            'pending' => $pending,
            'available' => $available,
        ];

        return view('admin.dashboard_agent', compact('agent', 'stats'));
    }

    /** Collected amount per month for the last 6 months. */
    private function salesSeries(): array
    {
        $labels = [];
        $values = [];
        for ($i = 5; $i >= 0; $i--) {
            $month = now()->subMonths($i);
            $labels[] = $month->format('M Y');
            $values[] = (float) Payment::whereYear('created_at', $month->year)
                ->whereMonth('created_at', $month->month)
                ->sum('amount');
        }

        return [$labels, $values];
    }
}
