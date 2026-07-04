<?php

namespace App\Services;

use App\Models\Agent;
use Illuminate\Support\Facades\DB;

class AgentTreeService
{
    /**
     * Register a newly-created agent into the closure table.
     * Copies every ancestor path of the sponsor and appends the self-row (depth 0).
     * This is the ONLY legitimate mutator of agent_tree.
     */
    public function register(Agent $agent, ?Agent $sponsor = null): void
    {
        DB::transaction(function () use ($agent, $sponsor) {
            $rows = [];

            if ($sponsor) {
                // Every ancestor of the sponsor becomes an ancestor of the new agent, +1 depth.
                $ancestors = DB::table('agent_tree')
                    ->where('descendant_id', $sponsor->id)
                    ->get(['ancestor_id', 'depth']);

                foreach ($ancestors as $a) {
                    $rows[] = [
                        'ancestor_id' => $a->ancestor_id,
                        'descendant_id' => $agent->id,
                        'depth' => $a->depth + 1,
                    ];
                }
            }

            // Self-reference (depth 0) — always present.
            $rows[] = [
                'ancestor_id' => $agent->id,
                'descendant_id' => $agent->id,
                'depth' => 0,
            ];

            DB::table('agent_tree')->insert($rows);
        });
    }

    /**
     * Ordered upline chain of an agent, nearest first (depth ASC), excluding self.
     * Returns a collection of {ancestor_id, depth}. Optionally limited to N levels.
     */
    public function uplineChain(int $agentId, ?int $limit = null)
    {
        $query = DB::table('agent_tree')
            ->where('descendant_id', $agentId)
            ->where('depth', '>', 0)
            ->orderBy('depth')
            ->select('ancestor_id', 'depth');

        if ($limit !== null) {
            $query->limit($limit);
        }

        return $query->get();
    }

    /**
     * Commission chain for a SELLER: self (depth 0) + uplines, ordered depth ASC,
     * limited to $levels rows. Index i maps to commission level i+1
     * (level 1 = the seller, level 2 = direct sponsor, ...).
     */
    public function commissionChain(int $sellerId, int $levels)
    {
        return DB::table('agent_tree')
            ->where('descendant_id', $sellerId)
            ->where('depth', '<', $levels)
            ->orderBy('depth')
            ->limit($levels)
            ->pluck('ancestor_id')
            ->all();
    }

    /**
     * Depth of an agent below the top of its tree (0 = a root/top agent).
     */
    public function depth(int $agentId): int
    {
        return (int) DB::table('agent_tree')
            ->where('descendant_id', $agentId)
            ->max('depth');
    }
}
