<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CommissionRun;
use App\Services\CommissionService;
use Illuminate\Http\Request;
use RuntimeException;

class CommissionController extends Controller
{
    public function index()
    {
        $runs = CommissionRun::with('booking')->latest()->get();

        return view('admin.commissions.index', compact('runs'));
    }

    public function show(CommissionRun $commission)
    {
        $commission->load('booking.package', 'splits.agent.user');

        return view('admin.commissions.show', ['run' => $commission]);
    }

    public function promote(Request $request, CommissionRun $commission, CommissionService $service)
    {
        try {
            $service->promote($commission, $request->user()->id);
        } catch (RuntimeException $e) {
            return back()->withErrors(['run' => $e->getMessage()]);
        }

        return back()->with('status', "Commission run #{$commission->id} promoted.");
    }
}
