<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CommissionLevel;
use Illuminate\Http\Request;

class CommissionLevelController extends Controller
{
    public function index()
    {
        $levels = CommissionLevel::ordered();
        $totalPercent = $levels->sum('percent');
        $nextLevel = ($levels->max('level') ?? 0) + 1;

        return view('admin.commission_levels.index', compact('levels', 'totalPercent', 'nextLevel'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'level' => ['required', 'integer', 'min:1', 'unique:commission_levels,level'],
            'percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'label' => ['nullable', 'string', 'max:255'],
        ]);

        CommissionLevel::create($data);

        return back()->with('status', "Level {$data['level']} added — cascade now pays deeper.");
    }

    public function update(Request $request, CommissionLevel $commissionLevel)
    {
        $data = $request->validate([
            'percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'label' => ['nullable', 'string', 'max:255'],
        ]);

        $commissionLevel->update($data);

        return back()->with('status', "Level {$commissionLevel->level} updated.");
    }

    public function destroy(CommissionLevel $commissionLevel)
    {
        // Only the deepest level may be removed, so the cascade stays contiguous from level 1.
        $maxLevel = CommissionLevel::max('level');
        if ($commissionLevel->level !== (int) $maxLevel) {
            return back()->withErrors([
                'level' => 'Only the deepest level can be removed (keep levels contiguous).',
            ]);
        }

        $level = $commissionLevel->level;
        $commissionLevel->delete();

        return back()->with('status', "Level {$level} removed — cascade is now shallower.");
    }
}
