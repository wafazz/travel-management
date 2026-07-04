<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Agent;
use Illuminate\Http\Request;

class AgentController extends Controller
{
    public function index()
    {
        $agents = Agent::with('user')->withCount('recruits')->latest()->get();

        return view('admin.agents.index', compact('agents'));
    }

    public function approveKyc(Agent $agent)
    {
        $agent->update(['kyc_status' => 'approved']);

        return back()->with('status', "KYC approved for {$agent->agent_code}.");
    }

    public function tree(Request $request)
    {
        $user = $request->user();
        $all = Agent::with('user')->get();

        // Roots: admins see the whole forest; an agent sees only their own subtree.
        if ($user->hasAnyRole(['super_admin', 'admin'])) {
            $roots = $all->whereNull('sponsor_id');
        } else {
            $roots = $user->agent ? collect([$user->agent]) : collect();
        }

        // Group children by sponsor for O(1) lookup during the recursive render.
        $bySponsor = $all->groupBy('sponsor_id');

        return view('admin.agents.tree', compact('roots', 'bySponsor'));
    }
}
