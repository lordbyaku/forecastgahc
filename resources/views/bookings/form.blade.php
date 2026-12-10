@extends('layouts.app', ['title' => $booking->exists ? 'Edit Forecast' : 'Input Forecast'])
@php
    use App\Enums\BookingStatus;
    $fmt = fn ($v) => $v === null || $v === '' ? '' : number_format((float) $v, 0, ',', '.');

    $rooms = old('rooms', $booking->rooms?->map(fn ($r) => [
        'room_type_id' => $r->room_type_id, 'check_in' => $r->check_in->toDateString(), 'check_out' => $r->check_out->toDateString(),
        'rooms' => $r->rooms, 'rate' => $fmt($r->rate),
    ])->all() ?? []);

    $events = old('events', $booking->events?->map(fn ($e) => [
        'event_date' => $e->event_date->toDateString(), 'start_time' => substr($e->start_time, 0, 5), 'end_time' => substr($e->end_time, 0, 5),
        'function_type_id' => $e->function_type_id, 'meeting_package_id' => $e->meeting_package_id, 'setup_style_id' => $e->setup_style_id,
        'pax' => $e->pax, 'package_rate' => $fmt($e->package_rate), 'meal_lunch' => $e->meal_lunch, 'meal_dinner' => $e->meal_dinner,
        'meal_coffee_break' => $e->meal_coffee_break, 'meeting_room_ids' => $e->meetingRooms->pluck('id')->all(), 'notes' => $e->notes,
    ])->all() ?? []);

    if (! $booking->exists && ! old('events') && $prefillEvent) {
        $events = [array_merge([
            'start_time' => '08:00', 'end_time' => '12:00', 'function_type_id' => '', 'meeting_package_id' => '', 'setup_style_id' => '',
            'pax' => 0, 'package_rate' => '', 'meal_lunch' => false, 'meal_dinner' => false, 'meal_coffee_break' => false, 'notes' => '',
        ], $prefillEvent)];
    }
    // Normalisasi nilai dari old() (string) supaya Alpine bekerja.
    $events = array_map(fn ($e) => array_merge($e, [
        'meeting_room_ids' => array_map('intval', $e['meeting_room_ids'] ?? []),
        'meal_lunch' => ! empty($e['meal_lunch']), 'meal_dinner' => ! empty($e['meal_dinner']), 'meal_coffee_break' => ! empty($e['meal_coffee_break']),
    ]), $events);

    $initial = [
        'rooms' => array_values($rooms),
        'events' => array_values($events),
        'packages' => $packages->map(fn ($p) => ['id' => $p->id, 'price' => (float) $p->price_per_pax])->all(),
        'checkUrl' => route('availability.check'),
        'bookingId' => $booking->id,
    ];
    $statusNow = old('status', $booking->status?->value ?? 'inquiry');
@endphp

@section('content')
<form method="POST" action="{{ $booking->exists ? route('bookings.update', $booking) : route('bookings.store') }}"
      x-data="bookingForm(@js($initial))" class="mx-auto max-w-[1360px]">
    @csrf
    @if ($booking->exists) @method('PUT') @endif

    <header class="mb-5 flex flex-wrap items-end justify-between gap-4">
        <div>
            <div class="text-[13px] font-semibold text-muted">{{ $booking->exists ? 'Daftar Forecast › Edit' : 'Input Forecast › Baru' }}</div>
            <h1 class="mt-1 text-2xl font-extrabold">{{ $booking->exists ? $booking->company_name : 'Input Inquiry / Booking' }}</h1>
        </div>
        <div class="flex gap-2">
            <a href="{{ $booking->exists ? route('bookings.show', $booking) : route('dashboard') }}" class="btn-secondary">Batal</a>
            <button class="btn-primary">Simpan</button>
        </div>
    </header>

    <div class="flex flex-wrap items-start gap-5">
        <div class="min-w-0 flex-[999_1_620px] space-y-4">
            {{-- DATA UMUM --}}
            <section class="card p-5">
                <h2 class="mb-4 font-extrabold">Data umum</h2>
                <div class="grid grid-cols-[repeat(auto-fit,minmax(220px,1fr))] gap-4">
                    <div>
                        <label class="label" for="company_name">Company / nama event</label>
                        <input class="input" id="company_name" name="company_name" required maxlength="150" value="{{ old('company_name', $booking->company_name) }}">
                    </div>
                    <div>
                        <label class="label" for="segment_id">Segment</label>
                        <select class="input" id="segment_id" name="segment_id">
                            <option value="">-</option>
                            @foreach ($segments as $s)<option value="{{ $s->id }}" @selected((string) old('segment_id', $booking->segment_id) === (string) $s->id)>{{ $s->name }}</option>@endforeach
                        </select>
                    </div>
                    <div>
                        <label class="label" for="sales_id">Sales in charge</label>
                        <select class="input" id="sales_id" name="sales_id" @disabled(! auth()->user()->isManagerOrAdmin())>
                            @foreach ($salesList as $s)<option value="{{ $s->id }}" @selected((string) old('sales_id', $booking->sales_id) === (string) $s->id)>{{ $s->name }}</option>@endforeach
                        </select>
                        @unless (auth()->user()->isManagerOrAdmin())<input type="hidden" name="sales_id" value="{{ $booking->sales_id }}">@endunless
                    </div>
                    <div>
                        <label class="label" for="contact_name">PIC tamu</label>
                        <input class="input" id="contact_name" name="contact_name" maxlength="100" value="{{ old('contact_name', $booking->contact_name) }}">
                    </div>
                    <div>
                        <label class="label" for="contact_phone">Telepon PIC</label>
                        <input class="input" id="contact_phone" name="contact_phone" maxlength="40" value="{{ old('contact_phone', $booking->contact_phone) }}">
                    </div>
                    <div>
                        <label class="label" for="cut_off_date">Cut off date</label>
                        <input class="input" type="date" id="cut_off_date" name="cut_off_date" value="{{ old('cut_off_date', $booking->cut_off_date?->toDateString()) }}">
                    </div>
                </div>
                <fieldset class="mt-4">
                    <legend class="label">Status</legend>
                    <div class="flex flex-wrap gap-2">
                        @foreach (BookingStatus::options() as $value => $label)
                            @continue($value === 'cancel')
                            <label class="status-pill status-{{ $value }} cursor-pointer">
                                <input type="radio" name="status" value="{{ $value }}" class="sr-only" @checked($statusNow === $value)>
                                <span><svg class="status-pill-check" viewBox="0 0 24 24" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                    <p class="mt-2 text-xs text-muted">Status terpilih ditandai warna penuh dan centang. Untuk cancel, buka detail booking lalu isi alasan cancel.</p>
                </fieldset>
            </section>

            {{-- AKOMODASI --}}
            <section class="card p-5">
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="font-extrabold">Akomodasi</h2>
                    <button type="button" class="btn-secondary text-[13px]" @click="addRoom()"><x-icon name="plus" class="size-4" />Tambah kamar</button>
                </div>
                <p x-show="!rooms.length" class="text-sm text-muted">Tidak ada akomodasi. Klik "Tambah kamar" jika tamu menginap.</p>
                <template x-for="(row, i) in rooms" :key="i">
                    <div class="mb-3 rounded-xl border border-line p-4">
                        <div class="grid grid-cols-[repeat(auto-fit,minmax(150px,1fr))] gap-3">
                            <div>
                                <label class="label" :for="'ci'+i">Check-in</label>
                                <input class="input" type="date" :id="'ci'+i" :name="`rooms[${i}][check_in]`" x-model="row.check_in" required>
                            </div>
                            <div>
                                <label class="label" :for="'co'+i">Check-out</label>
                                <input class="input" type="date" :id="'co'+i" :name="`rooms[${i}][check_out]`" x-model="row.check_out" required>
                            </div>
                            <div>
                                <label class="label" :for="'rt'+i">Type room</label>
                                <select class="input" :id="'rt'+i" :name="`rooms[${i}][room_type_id]`" x-model="row.room_type_id" required>
                                    <option value="">Pilih</option>
                                    @foreach ($roomTypes as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach
                                </select>
                            </div>
                            <div>
                                <label class="label" :for="'rq'+i">Room req</label>
                                <input class="input" type="number" min="1" :id="'rq'+i" :name="`rooms[${i}][rooms]`" x-model="row.rooms" required>
                            </div>
                            <div>
                                <label class="label" :for="'rr'+i">Rate (Rp)</label>
                                <input class="input" inputmode="numeric" :id="'rr'+i" :name="`rooms[${i}][rate]`" x-model="row.rate" @blur="formatRate(row, 'rate')" required>
                            </div>
                        </div>
                        <div class="mt-3 flex flex-wrap items-center justify-between gap-3 rounded-lg bg-[#f4f7f7] px-3 py-2 text-[13px] text-[#3d4752]">
                            <span>Room night: <b x-text="nights(row)"></b> · Total: <b x-text="nights(row) * (Number(row.rooms)||0)"></b> RN · Est. revenue: <b x-text="fmt(roomRevenue(row))"></b></span>
                            <button type="button" class="text-xs font-bold text-red-700 hover:underline" @click="removeRoom(i)">Hapus baris</button>
                        </div>
                    </div>
                </template>
            </section>

            {{-- BANQUET --}}
            <section class="card p-5">
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="font-extrabold">Banquet / Meeting</h2>
                    <button type="button" class="btn-secondary text-[13px]" @click="addEvent()"><x-icon name="plus" class="size-4" />Tambah acara</button>
                </div>
                <p x-show="!events.length" class="text-sm text-muted">Tidak ada acara. Klik "Tambah acara" untuk meeting, wedding, dll.</p>
                <template x-for="(ev, i) in events" :key="i">
                    <div class="mb-3 rounded-xl border border-line p-4">
                        <div class="grid grid-cols-[repeat(auto-fit,minmax(150px,1fr))] gap-3">
                            <div>
                                <label class="label" :for="'ed'+i">Tanggal acara</label>
                                <input class="input" type="date" :id="'ed'+i" :name="`events[${i}][event_date]`" x-model="ev.event_date" @change="checkConflicts(i)" required>
                            </div>
                            <div>
                                <label class="label" :for="'st'+i">Jam mulai</label>
                                <input class="input" type="time" :id="'st'+i" :name="`events[${i}][start_time]`" x-model="ev.start_time" @change="checkConflicts(i)" required>
                            </div>
                            <div>
                                <label class="label" :for="'et'+i">Jam selesai</label>
                                <input class="input" type="time" :id="'et'+i" :name="`events[${i}][end_time]`" x-model="ev.end_time" @change="checkConflicts(i)" required>
                            </div>
                            <div>
                                <label class="label" :for="'ft'+i">Type of function</label>
                                <select class="input" :id="'ft'+i" :name="`events[${i}][function_type_id]`" x-model="ev.function_type_id">
                                    <option value="">-</option>
                                    @foreach ($functionTypes as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach
                                </select>
                            </div>
                            <div>
                                <label class="label" :for="'pk'+i">Paket</label>
                                <select class="input" :id="'pk'+i" :name="`events[${i}][meeting_package_id]`" x-model="ev.meeting_package_id" @change="applyPackage(ev)">
                                    <option value="">-</option>
                                    @foreach ($packages as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach
                                </select>
                            </div>
                            <div>
                                <label class="label" :for="'px'+i">Pax</label>
                                <input class="input" type="number" min="0" :id="'px'+i" :name="`events[${i}][pax]`" x-model="ev.pax" required>
                            </div>
                            <div>
                                <label class="label" :for="'su'+i">Set up</label>
                                <select class="input" :id="'su'+i" :name="`events[${i}][setup_style_id]`" x-model="ev.setup_style_id">
                                    <option value="">-</option>
                                    @foreach ($setupStyles as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach
                                </select>
                            </div>
                            <div>
                                <label class="label" :for="'pr'+i">Paket rate (Rp)</label>
                                <input class="input" inputmode="numeric" :id="'pr'+i" :name="`events[${i}][package_rate]`" x-model="ev.package_rate" @blur="formatRate(ev, 'package_rate')" required>
                            </div>
                        </div>

                        <fieldset class="mt-4">
                            <legend class="label">Venue (bisa lebih dari satu)</legend>
                            <div class="flex flex-wrap gap-2">
                                @foreach ($meetingRooms as $mr)
                                    <button type="button" class="btn rounded-xl border text-[13px] font-semibold"
                                            :class="ev.meeting_room_ids.includes({{ $mr->id }}) ? 'border-brand bg-brand-soft text-brand-dark' : 'border-[#d5dae0] bg-white text-ink'"
                                            :aria-pressed="ev.meeting_room_ids.includes({{ $mr->id }}).toString()"
                                            @if ($mr->isCombined()) title="Gabungan: {{ $meetingRooms->whereIn('id', $mr->partIds())->pluck('name')->join(' + ') }}" @endif
                                            @click="toggleRoom(ev, {{ $mr->id }}, i)">{{ $mr->name }}@if ($mr->isCombined())<span class="ml-1 text-[10px] font-normal text-muted">({{ $meetingRooms->whereIn('id', $mr->partIds())->pluck('name')->join(' + ') }})</span>@endif</button>
                                @endforeach
                            </div>
                            <p class="mt-1 text-xs text-muted">Ruang gabungan otomatis memblokir ruang bagiannya, dan sebaliknya.</p>
                            <template x-for="id in ev.meeting_room_ids" :key="id">
                                <input type="hidden" :name="`events[${i}][meeting_room_ids][]`" :value="id">
                            </template>
                        </fieldset>

                        <template x-if="(conflicts[i] || []).length">
                            <div class="mt-3 rounded-lg border border-amber-200 bg-amber-50 p-3 text-[13px] text-[#7a3907]" role="alert">
                                <div class="flex items-center gap-2 font-bold"><x-icon name="alert" class="size-4" />Ruang sudah terisi di jam tersebut:</div>
                                <ul class="mt-1 list-disc pl-5">
                                    <template x-for="c in conflicts[i]">
                                        <li x-text="`${c.company} — ${c.rooms}, ${c.time} (${c.status}, ${c.sales ?? '-'})`"></li>
                                    </template>
                                </ul>
                            </div>
                        </template>

                        <div class="mt-4 flex flex-wrap gap-5 text-[13px]">
                            <span class="font-semibold text-[#3d4752]">Meals plan:</span>
                            <label class="flex items-center gap-2"><input type="checkbox" value="1" class="size-4 accent-brand" :name="`events[${i}][meal_lunch]`" x-model="ev.meal_lunch">Lunch</label>
                            <label class="flex items-center gap-2"><input type="checkbox" value="1" class="size-4 accent-brand" :name="`events[${i}][meal_dinner]`" x-model="ev.meal_dinner">Dinner</label>
                            <label class="flex items-center gap-2"><input type="checkbox" value="1" class="size-4 accent-brand" :name="`events[${i}][meal_coffee_break]`" x-model="ev.meal_coffee_break">Coffee break</label>
                        </div>
                        <div class="mt-3">
                            <label class="label" :for="'nt'+i">Catatan acara</label>
                            <input class="input" :id="'nt'+i" maxlength="255" :name="`events[${i}][notes]`" x-model="ev.notes">
                        </div>
                        <div class="mt-3 flex flex-wrap items-center justify-between gap-3 rounded-lg bg-[#f4f7f7] px-3 py-2 text-[13px] text-[#3d4752]">
                            <span>Est. BQT revenue: <b x-text="fmt(eventRevenue(ev))"></b> (pax × paket rate)</span>
                            <button type="button" class="text-xs font-bold text-red-700 hover:underline" @click="removeEvent(i)">Hapus acara</button>
                        </div>
                    </div>
                </template>
            </section>

            <section class="card p-5">
                <label class="label" for="notes">Catatan</label>
                <textarea class="input min-h-24" id="notes" name="notes" maxlength="2000">{{ old('notes', $booking->notes) }}</textarea>
            </section>
        </div>

        <aside class="flex flex-[1_1_320px] flex-col gap-4 xl:sticky xl:top-6">
            <section class="card bg-sidebar p-5 text-white">
                <div class="text-sm text-[#c5cdd5]">Total estimasi revenue</div>
                <div class="mt-1 text-3xl font-extrabold" x-text="fmt(totalRoom() + totalEvent())"></div>
                <div class="mt-1 text-xs text-[#c5cdd5]">Room <span x-text="fmt(totalRoom())"></span> + Banquet <span x-text="fmt(totalEvent())"></span></div>
            </section>
            @if (auth()->user()->isManagerOrAdmin())
                <label class="card flex items-start gap-3 p-4 text-[13px]">
                    <input type="checkbox" name="allow_conflict" value="1" class="mt-0.5 size-4 accent-brand" @checked(old('allow_conflict'))>
                    <span><b>Izinkan walau bentrok</b><br><span class="text-muted">Hanya Admin/Manager. Dipakai bila ruang memang dipakai bersama atau sudah dikoordinasikan.</span></span>
                </label>
            @endif
            <button class="btn-primary w-full">Simpan</button>
        </aside>
    </div>
</form>
@endsection
