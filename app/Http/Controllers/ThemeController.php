<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Admin/Manager memilih satu tema tampilan yang berlaku untuk semua pengguna. */
class ThemeController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        Gate::authorize('manage-theme');
        $data = $request->validate(['theme' => ['required', Rule::in(array_keys(Setting::THEMES))]]);

        $old = Setting::theme();
        Setting::put('theme', $data['theme']);
        if ($old !== $data['theme']) {
            ActivityLog::record('theme', null, ['theme' => ['old' => $old, 'new' => $data['theme']]], 'Tema tampilan diubah ke '.Setting::THEMES[$data['theme']]);
        }

        return back()->with('status', 'Tema '.Setting::THEMES[$data['theme']].' diterapkan untuk semua pengguna.');
    }
}
