<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\CommissionLevel;
use App\Models\CommissionRun;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CommissionService
{
    public function __construct(private AgentTreeService $tree) {}

    /**
     * PURE calculation — no DB writes. Walks the seller's commission chain
     * (self = level 1, sponsor = level 2, ...) across the admin-defined
     * `commission_levels`. The NUMBER of levels = the cascade depth (dynamic).
     * Orphan levels (chain shorter than levels) follow the `orphan_commission` policy.
     *
     * @return array{base: float, total: float, splits: array<int, array>}
     */
    public function calculate(Booking $booking): array
    {
        $empty = ['base' => (float) $booking->amount, 'total' => 0.0, 'splits' => []];

        if (! $booking->agent_id) {
            return $empty; // no referring agent → no commission
        }

        $levels = CommissionLevel::ordered();
        if ($levels->isEmpty()) {
            return $empty;
        }

        $base = (float) $booking->amount;
        $override = $booking->package?->commission_override_pct;      // level-1 (seller) override
        $chain = $this->tree->commissionChain($booking->agent_id, $levels->count()); // agent_ids, index = level-1
        $policy = Setting::get('orphan_commission', 'hq');

        $splits = [];
        foreach ($levels->values() as $i => $level) {
            $percent = ($i === 0 && $override !== null) ? (float) $override : (float) $level->percent;
            $amount = round($base * $percent / 100, 2);
            if ($amount <= 0) {
                continue;
            }

            $agentId = $chain[$i] ?? null;

            if ($agentId !== null) {
                $splits[] = $this->split($agentId, 'agent', $level->level, $percent, $amount);
                continue;
            }

            // Orphan level — no agent at this depth.
            match ($policy) {
                'hq' => $splits[] = $this->split(null, 'hq', $level->level, $percent, $amount),
                'seller' => $splits[] = $this->split($chain[0] ?? null, 'agent', $level->level, $percent, $amount),
                default => null, // 'burn' — pay nobody
            };
        }

        $total = round(array_sum(array_column($splits, 'amount')), 2);

        return ['base' => $base, 'total' => $total, 'splits' => $splits];
    }

    /**
     * Idempotent commit. One run per booking (DB unique on booking_id).
     * Runs land in `pending` (default-deny) — payout requires an explicit promote().
     */
    public function commit(Booking $booking, array $calc): CommissionRun
    {
        if ($existing = CommissionRun::where('booking_id', $booking->id)->first()) {
            return $existing; // already committed — never double-pay
        }

        return DB::transaction(function () use ($booking, $calc) {
            $run = CommissionRun::create([
                'booking_id' => $booking->id,
                'base_amount' => $calc['base'],
                'total' => $calc['total'],
                'status' => 'pending',
            ]);

            foreach ($calc['splits'] as $s) {
                $run->splits()->create($s);
            }

            return $run;
        });
    }

    /**
     * Convenience used by the booking paid-hook: calculate + commit.
     */
    public function run(Booking $booking): ?CommissionRun
    {
        if (! $booking->agent_id) {
            return null;
        }

        return $this->commit($booking, $this->calculate($booking));
    }

    /**
     * Reverse a run on refund — writes NEGATIVE mirror splits so the ledger nets out.
     * Idempotent: a run is only reversed once.
     */
    public function reverse(Booking $booking): ?CommissionRun
    {
        $run = CommissionRun::where('booking_id', $booking->id)->first();
        if (! $run || $run->status === 'reversed') {
            return $run;
        }

        return DB::transaction(function () use ($run) {
            $wasPromoted = $run->status === 'promoted';

            foreach ($run->splits()->where('is_reversal', false)->get() as $s) {
                $run->splits()->create([
                    'agent_id' => $s->agent_id,
                    'beneficiary' => $s->beneficiary,
                    'level' => $s->level,
                    'percent' => $s->percent,
                    'amount' => -1 * (float) $s->amount,
                    'is_reversal' => true,
                ]);
            }

            // If wallets were already credited, claw the funds back.
            if ($wasPromoted) {
                app(WalletService::class)->clawbackRun($run);
            }

            $run->update(['status' => 'reversed', 'reversed_at' => now()]);

            return $run;
        });
    }

    /**
     * Promote a pending run — the gated payout step (caller enforces commission.adjust).
     * Phase 6 will credit agent + HQ wallets here.
     */
    public function promote(CommissionRun $run, ?int $userId = null): CommissionRun
    {
        if (! $run->isPending()) {
            throw new RuntimeException("Only pending runs can be promoted (current: {$run->status}).");
        }

        return DB::transaction(function () use ($run, $userId) {
            $run->update([
                'status' => 'promoted',
                'promoted_at' => now(),
                'promoted_by' => $userId,
            ]);

            app(WalletService::class)->creditRun($run);

            return $run;
        });
    }

    private function split(?int $agentId, string $beneficiary, int $level, float $percent, float $amount): array
    {
        return [
            'agent_id' => $agentId,
            'beneficiary' => $beneficiary,
            'level' => $level,
            'percent' => $percent,
            'amount' => $amount,
        ];
    }
}
