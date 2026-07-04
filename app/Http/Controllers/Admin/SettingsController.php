<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function layers()
    {
        $settings = [
            'agent_max_depth' => Setting::get('agent_max_depth', 0),
            'hold_days' => Setting::get('hold_days', 30),
            'orphan_commission' => Setting::get('orphan_commission', 'hq'),
            'kyc_required_for' => Setting::get('kyc_required_for', 'withdrawal'),
        ];

        return view('admin.settings.layers', compact('settings'));
    }

    public function updateLayers(Request $request)
    {
        $data = $request->validate([
            'agent_max_depth' => ['required', 'integer', 'min:0'],
            'hold_days' => ['required', 'integer', 'min:0'],
            'orphan_commission' => ['required', 'in:hq,burn,seller'],
            'kyc_required_for' => ['required', 'in:withdrawal,commission,registration'],
        ]);

        foreach ($data as $key => $value) {
            Setting::set($key, (string) $value);
        }

        return back()->with('status', 'Layer settings saved.');
    }
}
