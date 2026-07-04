<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Agent;
use App\Services\AgentRegistrationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();

            return redirect()->intended(route('admin.dashboard'));
        }

        return back()->withErrors(['email' => 'These credentials do not match our records.'])
            ->onlyInput('email');
    }

    public function showRegister(Request $request, ?string $code = null)
    {
        $code = $code ?? $request->query('ref');
        $sponsor = $code ? Agent::where('agent_code', $code)->with('user')->first() : null;

        return view('auth.register', compact('sponsor'));
    }

    public function register(Request $request, AgentRegistrationService $service)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'ref' => ['nullable', 'string', 'exists:agents,agent_code'],
        ]);

        $sponsor = ! empty($data['ref'])
            ? Agent::where('agent_code', $data['ref'])->first()
            : null;

        $user = $service->register($data, $sponsor);
        Auth::login($user);

        return redirect()->route('admin.dashboard');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
