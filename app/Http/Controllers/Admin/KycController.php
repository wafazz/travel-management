<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Agent;
use Illuminate\Http\Request;

class KycController extends Controller
{
    /** Agent-facing KYC upload page. */
    public function show(Request $request)
    {
        $agent = $request->user()->agent;
        if (! $agent) {
            return view('admin.agent_only', ['title' => 'KYC Verification', 'what' => 'KYC to submit']);
        }

        return view('admin.kyc.show', compact('agent'));
    }

    public function submit(Request $request)
    {
        $agent = $request->user()->agent;
        abort_unless($agent, 404);

        $data = $request->validate([
            'document' => 'required|file|mimes:jpg,jpeg,png,pdf|max:4096',
        ]);

        $agent->update([
            'kyc_document' => $data['document']->store('kyc', 'public'),
            'kyc_status' => 'submitted',
            'kyc_submitted_at' => now(),
            'kyc_note' => null,
        ]);

        return back()->with('status', 'KYC document submitted for review.');
    }

    /** Admin review queue. */
    public function review()
    {
        $agents = Agent::with('user')
            ->whereIn('kyc_status', ['submitted', 'approved', 'rejected'])
            ->latest('kyc_submitted_at')
            ->get();

        return view('admin.kyc.review', compact('agents'));
    }

    public function approve(Agent $agent)
    {
        $agent->update(['kyc_status' => 'approved', 'kyc_note' => null]);

        return back()->with('status', "KYC approved for {$agent->agent_code}.");
    }

    public function reject(Request $request, Agent $agent)
    {
        $data = $request->validate(['kyc_note' => 'nullable|string|max:255']);
        $agent->update(['kyc_status' => 'rejected', 'kyc_note' => $data['kyc_note'] ?? 'Rejected']);

        return back()->with('status', "KYC rejected for {$agent->agent_code}.");
    }
}
