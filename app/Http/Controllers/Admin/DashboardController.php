<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Enums\BookingStatus;
use App\Models\Agent;
use App\Models\Booking;
use App\Models\CommissionRun;
use App\Models\CommissionSplit;
use App\Models\Package;
use App\Models\Payment;
use App\Services\WalletService;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(WalletService $wallet)
    {
        $user = auth()->user();

        if ($user->hasRole('agent') && ! $user->hasAnyRole(['super_admin', 'admin'])) {
            return $this->agentDashboard($user, $wallet);
        }

        $paidStatuses = [BookingStatus::Paid->value, BookingStatus::Fulfilled->value, BookingStatus::PartiallyPaid->value];

        $kpis = [
            'collected' => (float) Booking::sum('amount_paid'),
            'bookings' => Booking::count(),
            'agents' => Agent::where('status', 'active')->count(),
            'pending_commission' => (float) CommissionRun::where('status', 'pending')->sum('total'),
            'paid_bookings' => Booking::whereIn('status', $paidStatuses)->count(),
            'packages' => Package::active()->count(),
        ];
        $kpis['conversion'] = $kpis['bookings'] > 0 ? round($kpis['paid_bookings'] / $kpis['bookings'] * 100) : 0;
        $kpis['avg_booking'] = $kpis['bookings'] > 0 ? round($kpis['collected'] / $kpis['bookings'], 2) : 0;

        [$trendLabels, $trendValues] = $this->salesSeries();

        // Bookings by status (donut).
        $statusCounts = Booking::select('status', DB::raw('count(*) as c'))->groupBy('status')->pluck('c', 'status');
        $byStatus = collect(BookingStatus::cases())
            ->map(fn ($s) => ['label' => $s->label(), 'value' => (int) ($statusCounts[$s->value] ?? 0)])
            ->filter(fn ($r) => $r['value'] > 0)->values();

        // Revenue by package type (bar).
        $byType = Booking::join('packages', 'bookings.package_id', '=', 'packages.id')
            ->select('packages.type', DB::raw('SUM(bookings.amount_paid) as total'))
            ->groupBy('packages.type')->pluck('total', 'type');

        // Commission by run status.
        $commByStatus = CommissionRun::select('status', DB::raw('SUM(total) as total'))
            ->groupBy('status')->pluck('total', 'status');

        // Top agents by collected sales.
        $topAgents = Booking::join('agents', 'bookings.agent_id', '=', 'agents.id')
            ->join('users', 'agents.user_id', '=', 'users.id')
            ->select('users.name', 'agents.agent_code', DB::raw('SUM(bookings.amount_paid) as total'))
            ->groupBy('users.name', 'agents.agent_code')
            ->orderByDesc('total')->limit(5)->get();

        $recent = Booking::with('package', 'agent.user')->latest()->limit(8)->get();

        return view('admin.dashboard', compact(
            'kpis', 'trendLabels', 'trendValues', 'byStatus', 'byType', 'commByStatus', 'topAgents', 'recent'
        ));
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

    private function salesSeries(): array
    {
        $labels = [];
        $values = [];
        for ($i = 5; $i >= 0; $i--) {
            $month = now()->subMonths($i);
            $labels[] = $month->format('M');
            $values[] = (float) Payment::whereYear('created_at', $month->year)
                ->whereMonth('created_at', $month->month)->sum('amount');
        }

        return [$labels, $values];
    }
}
