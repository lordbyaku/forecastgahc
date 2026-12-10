<?php

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Http\Requests\BookingRequest;
use App\Models\Booking;
use App\Models\FunctionType;
use App\Models\MeetingPackage;
use App\Models\MeetingRoom;
use App\Models\RoomType;
use App\Models\Segment;
use App\Models\SetupStyle;
use App\Models\User;
use App\Services\AvailabilityService;
use App\Support\DateRange;
use App\Support\Period;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function __construct(private readonly AvailabilityService $availability) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Booking::class);

        // Booking tampil bila ada malam menginap atau acara di rentang tanggal.
        $period = Period::fromRequest($request);
        $f = $period->from->toDateString();
        $t = $period->to->toDateString();

        $bookings = Booking::query()
            ->with(['sales', 'segment', 'rooms', 'events.meetingRooms'])
            ->where(function ($q) use ($f, $t) {
                $q->whereHas('rooms', fn ($r) => DateRange::stayOverlaps($r, $f, $t))
                    ->orWhereHas('events', fn ($e) => DateRange::within($e, 'event_date', $f, $t));
            })
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($request->query('status') === null, fn ($q) => $q->where('status', '!=', BookingStatus::Cancel->value))
            ->when($request->query('sales'), fn ($q, $s) => $q->where('sales_id', $s))
            ->when($request->query('q'), fn ($q, $s) => $q->where('company_name', 'like', '%'.$s.'%'))
            ->latest('updated_at')
            ->paginate(25)
            ->withQueryString();

        return view('bookings.index', [
            'bookings' => $bookings,
            'period' => $period,
            'statuses' => BookingStatus::cases(),
            'salesList' => User::active()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Booking::class);

        $booking = new Booking(['status' => BookingStatus::Inquiry, 'sales_id' => $request->user()->id]);

        // Prefill dari klik kotak kosong di availability.
        $prefillEvent = null;
        if ($request->filled('date')) {
            $prefillEvent = [
                'event_date' => $request->query('date'),
                'meeting_room_ids' => array_filter([(int) $request->query('room')]),
            ];
        }

        return view('bookings.form', $this->formData($booking) + ['prefillEvent' => $prefillEvent]);
    }

    public function store(BookingRequest $request): RedirectResponse
    {
        $this->authorize('create', Booking::class);

        $booking = new Booking;
        $this->save($booking, $request);

        return redirect()->route('bookings.show', $booking)->with('status', 'Booking tersimpan.');
    }

    public function show(Booking $booking): View
    {
        $this->authorize('view', $booking);
        $booking->load(['sales', 'segment', 'rooms.roomType', 'events.meetingRooms', 'events.functionType', 'events.setupStyle', 'events.package']);

        return view('bookings.show', compact('booking'));
    }

    public function edit(Booking $booking): View
    {
        $this->authorize('update', $booking);
        abort_if($booking->status === BookingStatus::Cancel, 403, 'Booking yang sudah cancel tidak bisa diubah.');
        $booking->load(['rooms', 'events.meetingRooms']);

        return view('bookings.form', $this->formData($booking) + ['prefillEvent' => null]);
    }

    public function update(BookingRequest $request, Booking $booking): RedirectResponse
    {
        $this->authorize('update', $booking);
        abort_if($booking->status === BookingStatus::Cancel, 403);

        $this->save($booking, $request);

        return redirect()->route('bookings.show', $booking)->with('status', 'Perubahan tersimpan.');
    }

    public function cancel(Request $request, Booking $booking): RedirectResponse
    {
        $this->authorize('update', $booking);
        $data = $request->validate(['cancel_reason' => ['required', 'string', 'max:255']], [
            'cancel_reason.required' => 'Alasan cancel wajib diisi.',
        ]);

        $booking->update([
            'status' => BookingStatus::Cancel,
            'cancel_reason' => $data['cancel_reason'],
            'cancelled_at' => now(),
            'updated_by' => $request->user()->id,
        ]);

        return redirect()->route('bookings.show', $booking)->with('status', 'Booking dibatalkan.');
    }

    /**
     * Ganti status cepat dari Daftar Forecast tanpa membuka form edit.
     * Cancel wajib alasan; tentative/confirm tetap dicek bentrok meeting room.
     */
    public function quickStatus(Request $request, Booking $booking): RedirectResponse
    {
        $this->authorize('update', $booking);
        if ($booking->status === BookingStatus::Cancel) {
            return back()->withErrors(['status' => "{$booking->company_name} sudah cancel, status tidak bisa diubah."]);
        }

        $data = $request->validate([
            'status' => ['required', Rule::enum(BookingStatus::class)],
            'cancel_reason' => ['required_if:status,cancel', 'nullable', 'string', 'max:255'],
        ], ['cancel_reason.required_if' => 'Alasan cancel wajib diisi.']);
        $status = BookingStatus::from($data['status']);

        if ($status === $booking->status) {
            return back();
        }

        if ($status === BookingStatus::Cancel) {
            $booking->update([
                'status' => $status, 'cancel_reason' => $data['cancel_reason'],
                'cancelled_at' => now(), 'updated_by' => $request->user()->id,
            ]);

            return back()->with('status', "{$booking->company_name} dibatalkan.");
        }

        $events = $booking->events()->with('meetingRooms:id')->get()->map(fn ($e) => [
            'event_date' => $e->event_date->toDateString(),
            'start_time' => substr($e->start_time, 0, 5),
            'end_time' => substr($e->end_time, 0, 5),
            'meeting_room_ids' => $e->meetingRooms->pluck('id')->all(),
        ])->all();
        try {
            $this->guardConflicts(['status' => $status->value, 'events' => $events], $booking->id, false);
        } catch (ValidationException $e) {
            return back()->withErrors(['status' => "Status {$booking->company_name} tidak bisa diubah ke {$status->label()} karena bentrok meeting room. "
                .collect($e->errors())->flatten()->unique()->join(' ').' Buka Ubah untuk detailnya.']);
        }

        $booking->update(['status' => $status, 'updated_by' => $request->user()->id]);

        return back()->with('status', "Status {$booking->company_name} diubah ke {$status->label()}.");
    }

    public function destroy(Booking $booking): RedirectResponse
    {
        $this->authorize('delete', $booking);
        $booking->delete();

        return redirect()->route('bookings.index')->with('status', 'Booking dihapus.');
    }

    private function save(Booking $booking, BookingRequest $request): void
    {
        $data = $request->validated();
        $user = $request->user();

        // Sales biasa selalu jadi pemilik booking yang dia buat.
        if (! $user->isManagerOrAdmin()) {
            $data['sales_id'] = $booking->exists ? $booking->sales_id : $user->id;
        }

        $this->guardConflicts($data, $booking->id, $user->isManagerOrAdmin() && ! empty($data['allow_conflict']));

        DB::transaction(function () use ($booking, $data, $user) {
            $booking->fill([
                'company_name' => $data['company_name'],
                'segment_id' => $data['segment_id'] ?? null,
                'sales_id' => $data['sales_id'],
                'contact_name' => $data['contact_name'] ?? null,
                'contact_phone' => $data['contact_phone'] ?? null,
                'status' => $data['status'],
                'cut_off_date' => $data['cut_off_date'] ?? null,
                'notes' => $data['notes'] ?? null,
                'updated_by' => $user->id,
            ]);
            if (! $booking->exists) {
                $booking->created_by = $user->id;
            }
            $booking->save();

            $booking->rooms()->delete();
            foreach ($data['rooms'] ?? [] as $row) {
                $booking->rooms()->create([
                    'room_type_id' => $row['room_type_id'],
                    'check_in' => $row['check_in'],
                    'check_out' => $row['check_out'],
                    'rooms' => $row['rooms'],
                    'rate' => $row['rate'],
                ]);
            }

            $booking->events()->each(fn ($e) => $e->delete());
            foreach ($data['events'] ?? [] as $row) {
                $event = $booking->events()->create([
                    'event_date' => $row['event_date'],
                    'start_time' => $row['start_time'],
                    'end_time' => $row['end_time'],
                    'function_type_id' => $row['function_type_id'] ?? null,
                    'meeting_package_id' => $row['meeting_package_id'] ?? null,
                    'setup_style_id' => $row['setup_style_id'] ?? null,
                    'pax' => $row['pax'],
                    'package_rate' => $row['package_rate'],
                    'meal_lunch' => ! empty($row['meal_lunch']),
                    'meal_dinner' => ! empty($row['meal_dinner']),
                    'meal_coffee_break' => ! empty($row['meal_coffee_break']),
                    'notes' => $row['notes'] ?? null,
                ]);
                $event->meetingRooms()->sync($row['meeting_room_ids']);
            }
        });
    }

    /**
     * Booking tentative/confirm tidak boleh bentrok dengan booking tentative/confirm lain
     * di ruang & jam yang sama. Admin/manager boleh memaksa (allow_conflict).
     */
    private function guardConflicts(array $data, ?int $bookingId, bool $override): void
    {
        if ($override || ! in_array($data['status'], BookingStatus::blocking(), true)) {
            return;
        }

        $messages = [];
        foreach ($data['events'] ?? [] as $i => $row) {
            $conflicts = $this->availability
                ->conflicts($row['event_date'], $row['start_time'], $row['end_time'], $row['meeting_room_ids'], $bookingId)
                ->filter(fn ($e) => in_array($e->booking->status->value, BookingStatus::blocking(), true));

            foreach ($conflicts as $c) {
                $messages["events.$i.meeting_room_ids"][] = sprintf(
                    'Bentrok dengan %s (%s, %s, %s).',
                    $c->booking->company_name,
                    $c->meetingRooms->pluck('name')->join(', '),
                    $c->timeRange(),
                    $c->booking->status->label()
                );
            }
        }

        if ($messages) {
            throw ValidationException::withMessages($messages);
        }
    }

    private function formData(Booking $booking): array
    {
        return [
            'booking' => $booking,
            'segments' => Segment::active()->get(),
            'salesList' => User::active()->whereIn('role', ['sales', 'manager', 'admin'])->orderBy('name')->get(['id', 'name']),
            'roomTypes' => RoomType::active()->get(),
            'meetingRooms' => MeetingRoom::active()->get(),
            'functionTypes' => FunctionType::active()->get(),
            'setupStyles' => SetupStyle::active()->get(),
            'packages' => MeetingPackage::active()->get(),
        ];
    }
}
