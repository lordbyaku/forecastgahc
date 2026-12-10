<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Support\Period;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('view-logs');

        $today = CarbonImmutable::today();
        $period = Period::fromRequest($request, default: new Period($today->subDays(29), $today));

        $logs = ActivityLog::with('user')
            ->where('created_at', '>=', $period->from->startOfDay())
            ->where('created_at', '<', $period->to->addDay()->startOfDay())
            ->when($request->query('type'), fn ($q, $t) => $q->where('subject_type', $t))
            ->latest('created_at')
            ->paginate(50)
            ->withQueryString();

        return view('logs.index', [
            'logs' => $logs,
            'period' => $period,
            'types' => ActivityLog::query()->whereNotNull('subject_type')->distinct()->orderBy('subject_type')->pluck('subject_type'),
        ]);
    }
}
