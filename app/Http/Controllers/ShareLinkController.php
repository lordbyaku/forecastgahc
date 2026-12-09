<?php

namespace App\Http\Controllers;

use App\Models\ShareLink;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Admin/manager membuat link read-only untuk dibagikan tanpa login. */
class ShareLinkController extends Controller
{
    public function index(): View
    {
        Gate::authorize('manage-share');

        return view('share-links.index', ['links' => ShareLink::with('creator')->latest()->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('manage-share');

        $data = $request->validate([
            'label' => ['required', 'string', 'max:100'],
            'show_dashboard' => ['nullable', 'boolean'],
            'show_availability' => ['nullable', 'boolean'],
            'expires_in_days' => ['nullable', 'integer', 'min:1', 'max:365'],
        ]);

        if (! $request->boolean('show_dashboard') && ! $request->boolean('show_availability')) {
            return back()->withErrors(['label' => 'Pilih minimal satu halaman yang dibagikan.'])->withInput();
        }

        ShareLink::generate([
            'label' => $data['label'],
            'show_dashboard' => $request->boolean('show_dashboard'),
            'show_availability' => $request->boolean('show_availability'),
            'expires_at' => isset($data['expires_in_days']) ? now()->addDays((int) $data['expires_in_days']) : null,
            'created_by' => $request->user()->id,
        ]);

        return back()->with('status', 'Link read-only dibuat.');
    }

    public function revoke(ShareLink $shareLink): RedirectResponse
    {
        Gate::authorize('manage-share');
        $shareLink->update(['revoked_at' => now()]);

        return back()->with('status', 'Link dinonaktifkan.');
    }
}
