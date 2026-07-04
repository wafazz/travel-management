<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

class DashboardController extends Controller
{
    public function index()
    {
        $stats = [
            'agents' => 0,
            'bookings' => 0,
            'sales' => 0,
            'pending_commission' => 0,
        ];

        return view('admin.dashboard', compact('stats'));
    }
}
