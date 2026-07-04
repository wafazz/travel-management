<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Package;
use Illuminate\Http\Request;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class MarketingController extends Controller
{
    public function index(Request $request)
    {
        $agent = $request->user()->agent;
        if (! $agent) {
            return view('admin.agent_only', ['title' => 'Marketing Tools', 'what' => 'referral links']);
        }

        $referralUrl = url('/a/'.$agent->agent_code);
        $referralQr = base64_encode(QrCode::format('svg')->size(180)->generate($referralUrl));

        $packages = Package::active()->get()->map(function ($p) use ($agent) {
            $url = url('/'.$agent->agent_code.'/p/'.$p->slug);

            return [
                'name' => $p->name,
                'type' => $p->type,
                'url' => $url,
                'qr' => base64_encode(QrCode::format('svg')->size(120)->generate($url)),
            ];
        });

        return view('admin.marketing.index', compact('agent', 'referralUrl', 'referralQr', 'packages'));
    }
}
