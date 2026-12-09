<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('view-logs');

        $logs = ActivityLog::with('user')
            ->when($request->query('type'), fn ($q, $t) => $q->where('subject_type', $t))
            ->latest('created_at')
            ->paginate(50)
            ->withQueryString();

        return view('logs.index', [
            'logs' => $logs,
            'types' => ActivityLog::query()->whereNotNull('subject_type')->distinct()->orderBy('subject_type')->pluck('subject_type'),
        ]);
    }
}
