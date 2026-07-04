<?php

namespace App\Services;

use App\Models\Agent;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AgentRegistrationService
{
    public function __construct(private AgentTreeService $tree) {}

    /**
     * Create a user + agent under an optional sponsor.
     * Enforces the admin-configured recruitment depth cap (agent_max_depth).
     */
    public function register(array $data, ?Agent $sponsor = null): User
    {
        if ($sponsor) {
            $this->assertDepthAllowed($sponsor);
        }

        return DB::transaction(function () use ($data, $sponsor) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
            ]);
            $user->assignRole('agent');

            $agent = Agent::create([
                'user_id' => $user->id,
                'sponsor_id' => $sponsor?->id,
                'agent_code' => $this->generateCode(),
                'status' => 'active', // KYC gates withdrawal only (D9), not activation
                'kyc_status' => 'unverified',
            ]);

            $this->tree->register($agent, $sponsor);

            return $user;
        });
    }

    private function assertDepthAllowed(Agent $sponsor): void
    {
        $max = (int) Setting::get('agent_max_depth', 0);
        if ($max <= 0) {
            return; // unlimited
        }

        // depth of sponsor is 0-based; new agent sits one level deeper.
        $newDepth = $this->tree->depth($sponsor->id) + 1;
        if ($newDepth > $max) {
            throw ValidationException::withMessages([
                'ref' => "This network has reached the maximum depth of {$max} levels.",
            ]);
        }
    }

    private function generateCode(): string
    {
        do {
            $code = strtoupper(Str::random(8));
        } while (Agent::where('agent_code', $code)->exists());

        return $code;
    }
}
