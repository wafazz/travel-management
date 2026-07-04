<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Withdrawal;
use App\Services\WalletService;
use Illuminate\Http\Request;

class WithdrawalController extends Controller
{
    public function index(WalletService $wallet)
    {
        $withdrawals = Withdrawal::with('agent.user')->latest()->get();
        [$hqPending, $hqAvailable] = $wallet->balances(null); // HQ wallet

        return view('admin.withdrawals.index', compact('withdrawals', 'hqPending', 'hqAvailable'));
    }

    public function approve(Request $request, Withdrawal $withdrawal, WalletService $wallet)
    {
        $wallet->approveWithdrawal($withdrawal, $request->user()->id);

        return back()->with('status', "Withdrawal #{$withdrawal->id} approved.");
    }

    public function markPaid(Request $request, Withdrawal $withdrawal, WalletService $wallet)
    {
        $wallet->markPaid($withdrawal, $request->user()->id);

        return back()->with('status', "Withdrawal #{$withdrawal->id} marked paid.");
    }

    public function reject(Request $request, Withdrawal $withdrawal, WalletService $wallet)
    {
        $wallet->rejectWithdrawal($withdrawal, $request->user()->id);

        return back()->with('status', "Withdrawal #{$withdrawal->id} rejected and refunded.");
    }
}
