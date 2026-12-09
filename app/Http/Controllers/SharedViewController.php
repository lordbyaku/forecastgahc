<?php

namespace App\Http\Controllers;

use App\Models\ShareLink;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Halaman publik read-only lewat link share (tanpa login). */
class SharedViewController extends Controller
{
    public function show(Request $request, string $token, DashboardController $dashboard): View
    {
        $link = ShareLink::findValid($token);
        abort_unless($link, 404);

        $link->forceFill([
            'last_accessed_at' => now(),
            'access_count' => $link->access_count + 1,
        ])->saveQuietly();

        return view('share.show', $dashboard->data($request) + [
            'link' => $link,
            'token' => $token,
            'readOnly' => true,
        ]);
    }
}
