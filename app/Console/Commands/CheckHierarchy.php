<?php

namespace App\Console\Commands;

use App\Models\Agent;
use App\Models\Setting;
use App\Models\User;
use App\Services\AgentRegistrationService;
use App\Services\AgentTreeService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CheckHierarchy extends Command
{
    protected $signature = 'app:check-hierarchy';

    protected $description = 'Dev diagnostic: exercise the agent hierarchy, upline chain, and depth cap.';

    public function handle(AgentRegistrationService $reg, AgentTreeService $tree)
    {
        DB::table('agent_tree')->delete();
        Agent::query()->delete();
        User::where('email', 'like', 'chain%@t.test')->delete();

        Setting::set('agent_max_depth', '4');

        $prev = null;
        $codes = [];
        foreach (['A', 'B', 'C', 'D'] as $L) {
            $u = $reg->register(['name' => "Chain $L", 'email' => "chain$L@t.test", 'password' => 'password123'], $prev);
            $prev = $u->agent;
            $codes[$L] = $prev->agent_code;
        }

        $d = Agent::where('agent_code', $codes['D'])->first();
        $this->line('depth(D) = '.$tree->depth($d->id).' (expect 3)');

        $chain = collect($tree->uplineChain($d->id))
            ->map(fn ($r) => 'L'.$r->depth.':'.Agent::find($r->ancestor_id)->agent_code)->implode(' ');
        $this->line('Upline of D: '.$chain.' (expect L1:C L2:B L3:A)');

        try {
            $e = $reg->register(['name' => 'Chain E', 'email' => 'chainE@t.test', 'password' => 'password123'], $d)->agent;
            $this->info('E under D (depth 4 == max 4): ALLOWED — correct');
        } catch (\Throwable $ex) {
            $this->error('E under D FAILED: '.$ex->getMessage());
            return 1;
        }

        try {
            $reg->register(['name' => 'Chain F', 'email' => 'chainF@t.test', 'password' => 'password123'], $e);
            $this->error('F under E: ALLOWED — BUG, cap not enforced');
        } catch (ValidationException $ex) {
            $this->info('F under E (depth 5 > max 4): BLOCKED — "'.$ex->errors()['ref'][0].'"');
        }

        $this->line('closure rows total: '.DB::table('agent_tree')->count().' (expect 15 for a 5-node chain)');

        // cleanup
        DB::table('agent_tree')->delete();
        Agent::query()->delete();
        User::where('email', 'like', 'chain%@t.test')->delete();
        $this->info('Diagnostic complete (test data cleaned up).');

        return 0;
    }
}
