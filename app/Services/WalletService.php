<?php

namespace App\Services;

use App\Models\Agent;
use App\Models\CommissionRun;
use App\Models\Setting;
use App\Models\WalletTransaction;
use App\Models\Withdrawal;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WalletService
{
    /** Current [pending, available] for an agent (null = HQ wallet), summed from the ledger. */
    public function balances(?int $agentId): array
    {
        $row = WalletTransaction::query()
            ->when($agentId === null, fn ($q) => $q->whereNull('agent_id'), fn ($q) => $q->where('agent_id', $agentId))
            ->selectRaw('COALESCE(SUM(pending_delta),0) as pending, COALESCE(SUM(available_delta),0) as available')
            ->first();

        return [round((float) $row->pending, 2), round((float) $row->available, 2)];
    }

    public function pending(?int $agentId): float
    {
        return $this->balances($agentId)[0];
    }

    public function available(?int $agentId): float
    {
        return $this->balances($agentId)[1];
    }

    /** Append a ledger row, snapshotting the resulting bucket balances. */
    public function post(?int $agentId, float $pendingDelta, float $availableDelta, string $type, array $opts = []): WalletTransaction
    {
        return DB::transaction(function () use ($agentId, $pendingDelta, $availableDelta, $type, $opts) {
            [$pending, $available] = $this->balances($agentId);

            return WalletTransaction::create([
                'agent_id' => $agentId,
                'type' => $type,
                'pending_delta' => $pendingDelta,
                'available_delta' => $availableDelta,
                'pending_after' => round($pending + $pendingDelta, 2),
                'available_after' => round($available + $availableDelta, 2),
                'reference_type' => $opts['reference_type'] ?? null,
                'reference_id' => $opts['reference_id'] ?? null,
                'mature_at' => $opts['mature_at'] ?? null,
                'description' => $opts['description'] ?? null,
            ]);
        });
    }

    /**
     * Credit a promoted run's splits into each beneficiary's PENDING bucket.
     * Idempotent per split (reference guard). Agent splits → agent wallet, HQ splits → HQ wallet.
     */
    public function creditRun(CommissionRun $run): void
    {
        $holdDays = (int) Setting::get('hold_days', 30);
        $matureAt = now()->addDays($holdDays);
        $creditedPerAgent = [];

        foreach ($run->splits()->where('is_reversal', false)->where('amount', '>', 0)->get() as $split) {
            $already = WalletTransaction::where('reference_type', 'commission_split')
                ->where('reference_id', $split->id)->exists();
            if ($already) {
                continue;
            }

            $this->post($split->agent_id, (float) $split->amount, 0, 'earn_pending', [
                'reference_type' => 'commission_split',
                'reference_id' => $split->id,
                'mature_at' => $matureAt,
                'description' => 'Commission L'.$split->level.' (run #'.$run->id.')',
            ]);

            if ($split->agent_id) {
                $creditedPerAgent[$split->agent_id] = ($creditedPerAgent[$split->agent_id] ?? 0) + (float) $split->amount;
            }
        }

        // Notify each credited agent once with their total for this run.
        foreach ($creditedPerAgent as $agentId => $total) {
            $user = Agent::with('user')->find($agentId)?->user;
            $user?->notify(new \App\Notifications\CommissionPromotedNotification($total, $run->id));
        }
    }

    /**
     * Move matured pending holds into the available bucket. Returns count matured.
     */
    public function matureHolds(): int
    {
        $due = WalletTransaction::where('type', 'earn_pending')
            ->where('matured', false)
            ->whereNotNull('mature_at')
            ->where('mature_at', '<=', now())
            ->get();

        $count = 0;
        foreach ($due as $hold) {
            DB::transaction(function () use ($hold, &$count) {
                $this->post($hold->agent_id, -1 * (float) $hold->pending_delta, (float) $hold->pending_delta, 'mature', [
                    'reference_type' => 'wallet_transaction',
                    'reference_id' => $hold->id,
                    'description' => 'Hold released to available',
                ]);
                $hold->update(['matured' => true]);
                $count++;
            });
        }

        return $count;
    }

    /**
     * Clawback a reversed run — best-effort: pull from available first, then pending.
     */
    public function clawbackRun(CommissionRun $run): void
    {
        foreach ($run->splits()->where('is_reversal', false)->where('amount', '>', 0)->get() as $split) {
            $amount = (float) $split->amount;
            [$pending, $available] = $this->balances($split->agent_id);

            $fromAvailable = min($amount, max(0, $available));
            $fromPending = round($amount - $fromAvailable, 2);

            $this->post($split->agent_id, -1 * $fromPending, -1 * $fromAvailable, 'clawback', [
                'reference_type' => 'commission_split',
                'reference_id' => $split->id,
                'description' => 'Clawback on refund (run #'.$run->id.')',
            ]);
        }
    }

    /**
     * Agent requests a withdrawal — KYC-gated (D9), reserves the amount from available.
     */
    public function requestWithdrawal(Agent $agent, array $data): Withdrawal
    {
        if (Setting::get('kyc_required_for', 'withdrawal') === 'withdrawal' && $agent->kyc_status !== 'approved') {
            throw ValidationException::withMessages(['amount' => 'KYC must be approved before you can withdraw.']);
        }

        $amount = round((float) $data['amount'], 2);
        if ($amount <= 0) {
            throw ValidationException::withMessages(['amount' => 'Amount must be greater than zero.']);
        }
        if ($amount > $this->available($agent->id)) {
            throw ValidationException::withMessages([
                'amount' => 'Amount exceeds your available balance of RM '.number_format($this->available($agent->id), 2).'.',
            ]);
        }

        return DB::transaction(function () use ($agent, $data, $amount) {
            $withdrawal = Withdrawal::create([
                'agent_id' => $agent->id,
                'amount' => $amount,
                'status' => 'requested',
                'bank_name' => $data['bank_name'] ?? null,
                'bank_account' => $data['bank_account'] ?? null,
                'account_holder' => $data['account_holder'] ?? null,
            ]);

            // Reserve immediately so the balance can't be double-spent.
            $this->post($agent->id, 0, -$amount, 'withdraw_hold', [
                'reference_type' => 'withdrawal',
                'reference_id' => $withdrawal->id,
                'description' => 'Withdrawal requested (#'.$withdrawal->id.')',
            ]);

            return $withdrawal;
        });
    }

    public function approveWithdrawal(Withdrawal $withdrawal, ?int $userId = null): void
    {
        $withdrawal->update(['status' => 'approved', 'processed_by' => $userId, 'processed_at' => now()]);
        $this->notifyWithdrawal($withdrawal);
    }

    /** Mark an approved withdrawal as paid out (funds already reserved at request time). */
    public function markPaid(Withdrawal $withdrawal, ?int $userId = null): void
    {
        $withdrawal->update(['status' => 'paid', 'processed_by' => $userId, 'processed_at' => now()]);
        $this->notifyWithdrawal($withdrawal);
    }

    /** Reject a withdrawal — refunds the reserved amount back to available. */
    public function rejectWithdrawal(Withdrawal $withdrawal, ?int $userId = null): void
    {
        if (\in_array($withdrawal->status, ['rejected', 'paid'], true)) {
            return;
        }

        DB::transaction(function () use ($withdrawal, $userId) {
            $this->post($withdrawal->agent_id, 0, (float) $withdrawal->amount, 'withdraw_refund', [
                'reference_type' => 'withdrawal',
                'reference_id' => $withdrawal->id,
                'description' => 'Withdrawal rejected — refunded (#'.$withdrawal->id.')',
            ]);
            $withdrawal->update(['status' => 'rejected', 'processed_by' => $userId, 'processed_at' => now()]);
        });
        $this->notifyWithdrawal($withdrawal);
    }

    private function notifyWithdrawal(Withdrawal $withdrawal): void
    {
        $user = Agent::with('user')->find($withdrawal->agent_id)?->user;
        $user?->notify(new \App\Notifications\WithdrawalStatusNotification($withdrawal));
    }
}
