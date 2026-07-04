<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use PragmaRX\Google2FA\Google2FA;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class TwoFactorController extends Controller
{
    private function engine(): Google2FA
    {
        return new Google2FA();
    }

    /** Security settings page — enable/disable 2FA. */
    public function settings(Request $request)
    {
        return view('auth.security', ['user' => $request->user()]);
    }

    /** Show the QR + secret to set up an authenticator app. */
    public function setup(Request $request)
    {
        $google2fa = $this->engine();
        $secret = $request->session()->get('2fa_setup_secret') ?: $google2fa->generateSecretKey();
        $request->session()->put('2fa_setup_secret', $secret);

        $otpUrl = $google2fa->getQRCodeUrl(config('app.name'), $request->user()->email, $secret);
        $qr = base64_encode(QrCode::format('svg')->size(200)->generate($otpUrl));

        return view('auth.two_factor_setup', compact('secret', 'qr'));
    }

    /** Confirm setup by verifying a code, then persist the secret. */
    public function enable(Request $request)
    {
        $request->validate(['code' => 'required|string']);
        $secret = $request->session()->get('2fa_setup_secret');

        if (! $secret || ! $this->engine()->verifyKey($secret, $request->input('code'))) {
            return back()->withErrors(['code' => 'Invalid authentication code.']);
        }

        $request->user()->update([
            'two_factor_secret' => $secret,
            'two_factor_confirmed_at' => now(),
        ]);
        $request->session()->forget('2fa_setup_secret');
        $request->session()->put('2fa_passed', true);

        return redirect()->route('admin.security')->with('status', 'Two-factor authentication enabled.');
    }

    public function disable(Request $request)
    {
        $request->user()->update(['two_factor_secret' => null, 'two_factor_confirmed_at' => null]);

        return back()->with('status', 'Two-factor authentication disabled.');
    }

    /** Post-login challenge. */
    public function challenge()
    {
        return view('auth.two_factor_challenge');
    }

    public function verify(Request $request)
    {
        $request->validate(['code' => 'required|string']);
        $user = $request->user();

        if (! $user->two_factor_secret || ! $this->engine()->verifyKey($user->two_factor_secret, $request->input('code'))) {
            return back()->withErrors(['code' => 'Invalid authentication code.']);
        }

        $request->session()->put('2fa_passed', true);

        return redirect()->intended(route('admin.dashboard'));
    }
}
