<?php

namespace App\Http\Controllers;

use App\Services\AvailabilityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AvailabilityController extends Controller
{
    public function __construct(private readonly AvailabilityService $availability) {}

    public function index(Request $request): View
    {
        [$from, $to] = $this->availability->range($request->query('from'), $request->query('to'));

        return view('availability.index', [
            'grid' => $this->availability->grid($from, $to),
            'from' => $from,
            'to' => $to,
            'readOnly' => false,
        ]);
    }

    /** Dipanggil form input untuk cek bentrok ruang secara langsung. */
    public function check(Request $request): JsonResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date'],
            'start' => ['required', 'date_format:H:i'],
            'end' => ['required', 'date_format:H:i'],
            'rooms' => ['array'],
            'rooms.*' => ['integer'],
            'except' => ['nullable', 'integer'],
        ]);

        $conflicts = $this->availability->conflicts(
            $data['date'], $data['start'], $data['end'], $data['rooms'] ?? [], $data['except'] ?? null
        );

        return response()->json([
            'conflicts' => $conflicts->map(fn ($e) => [
                'company' => $e->booking->company_name,
                'time' => $e->timeRange(),
                'status' => $e->booking->status->label(),
                'sales' => $e->booking->sales?->name,
                'rooms' => $e->meetingRooms->pluck('name')->join(', '),
            ])->values(),
        ]);
    }
}
