<?php

namespace App\Http\Controllers;

use App\Models\Agent;
use App\Models\Package;
use Illuminate\Http\Request;

class PackageBrowseController extends Controller
{
    public function index(Request $request)
    {
        $type = $request->query('type');
        $packages = Package::active()
            ->when(in_array($type, Package::TYPES), fn ($q) => $q->where('type', $type))
            ->latest()
            ->get();

        return view('public.packages.index', [
            'packages' => $packages,
            'type' => $type,
            'agent' => null,
        ]);
    }

    public function show(Package $package)
    {
        abort_unless($package->is_active, 404);

        return view('public.packages.show', [
            'package' => $package,
            'details' => $package->details(),
            'agent' => null,
        ]);
    }

    /**
     * Per-agent landing for a specific package: /{code}/p/{slug}
     * Carries the referring agent so a later booking attributes to them.
     */
    public function agentShow(string $code, Package $package)
    {
        $agent = Agent::where('agent_code', $code)->firstOrFail();
        abort_unless($package->is_active, 404);

        return view('public.packages.show', [
            'package' => $package,
            'details' => $package->details(),
            'agent' => $agent,
        ]);
    }
}
