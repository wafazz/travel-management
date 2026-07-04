<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WalletTransaction;
use App\Models\Withdrawal;
use App\Services\WalletService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class WalletController extends Controller
{
    public function index(Request $request, WalletService $wallet)
    {
        $agent = $request->user()->agent;
        if (! $agent) {
            return view('admin.wallet.none');
        }

        [$pending, $available] = $wallet->balances($agent->id);

        return view('admin.wallet.index', [
            'agent' => $agent,
            'pending' => $pending,
            'available' => $available,
            'ledger' => WalletTransaction::where('agent_id', $agent->id)->latest()->limit(50)->get(),
            'withdrawals' => Withdrawal::where('agent_id', $agent->id)->latest()->get(),
        ]);
    }

    public function requestWithdrawal(Request $request, WalletService $wallet)
    {
        $agent = $request->user()->agent;
        if (! $agent) {
            return back()->withErrors(['amount' => 'Only agents have a wallet.']);
        }

        $data = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'bank_name' => 'required|string|max:255',
            'bank_account' => 'required|string|max:255',
            'account_holder' => 'required|string|max:255',
        ]);

        try {
            $wallet->requestWithdrawal($agent, $data);
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('status', 'Withdrawal requested.');
    }

    public function statement(Request $request, WalletService $wallet)
    {
        $agent = $request->user()->agent;
        abort_unless($agent, 404);

        [$pending, $available] = $wallet->balances($agent->id);
        $ledger = WalletTransaction::where('agent_id', $agent->id)->latest()->get();

        return \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.statement', compact('agent', 'ledger', 'pending', 'available'))
            ->download('statement-'.$agent->agent_code.'.pdf');
    }
}
