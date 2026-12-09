<?php

namespace App\Http\Requests;

use App\Enums\BookingStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class BookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // otorisasi dicek di controller lewat policy
    }

    protected function prepareForValidation(): void
    {
        $clean = fn ($v) => is_string($v) ? preg_replace('/[^\d]/', '', $v) : $v;

        $rooms = collect($this->input('rooms', []))
            ->filter(fn ($r) => filled($r['room_type_id'] ?? null) || filled($r['check_in'] ?? null))
            ->map(fn ($r) => array_merge($r, ['rate' => $clean($r['rate'] ?? 0)]))
            ->values()->all();

        $events = collect($this->input('events', []))
            ->filter(fn ($e) => filled($e['event_date'] ?? null))
            ->map(fn ($e) => array_merge($e, [
                'package_rate' => $clean($e['package_rate'] ?? 0),
                'start_time' => str_replace('.', ':', (string) ($e['start_time'] ?? '')),
                'end_time' => str_replace('.', ':', (string) ($e['end_time'] ?? '')),
            ]))
            ->values()->all();

        $this->merge(['rooms' => $rooms, 'events' => $events]);
    }

    public function rules(): array
    {
        $statuses = array_values(array_filter(
            array_keys(BookingStatus::options()),
            fn ($s) => $s !== BookingStatus::Cancel->value
        ));

        return [
            'company_name' => ['required', 'string', 'max:150'],
            'segment_id' => ['nullable', Rule::exists('segments', 'id')],
            'sales_id' => ['required', $this->route('booking')?->sales_id == $this->input('sales_id')
                ? Rule::exists('users', 'id')
                : Rule::exists('users', 'id')->where('is_active', true)],
            'contact_name' => ['nullable', 'string', 'max:100'],
            'contact_phone' => ['nullable', 'string', 'max:40'],
            'status' => ['required', Rule::in($statuses)],
            'cut_off_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'allow_conflict' => ['nullable', 'boolean'],

            'rooms' => ['array', 'max:20'],
            'rooms.*.room_type_id' => ['required', Rule::exists('room_types', 'id')],
            'rooms.*.check_in' => ['required', 'date'],
            'rooms.*.check_out' => ['required', 'date', 'after:rooms.*.check_in'],
            'rooms.*.rooms' => ['required', 'integer', 'min:1', 'max:500'],
            'rooms.*.rate' => ['required', 'numeric', 'min:0'],

            'events' => ['array', 'max:30'],
            'events.*.event_date' => ['required', 'date'],
            'events.*.start_time' => ['required', 'date_format:H:i'],
            'events.*.end_time' => ['required', 'date_format:H:i', 'after:events.*.start_time'],
            'events.*.function_type_id' => ['nullable', Rule::exists('function_types', 'id')],
            'events.*.meeting_package_id' => ['nullable', Rule::exists('meeting_packages', 'id')],
            'events.*.setup_style_id' => ['nullable', Rule::exists('setup_styles', 'id')],
            'events.*.pax' => ['required', 'integer', 'min:0', 'max:10000'],
            'events.*.package_rate' => ['required', 'numeric', 'min:0'],
            'events.*.meal_lunch' => ['nullable', 'boolean'],
            'events.*.meal_dinner' => ['nullable', 'boolean'],
            'events.*.meal_coffee_break' => ['nullable', 'boolean'],
            'events.*.meeting_room_ids' => ['required', 'array', 'min:1'],
            'events.*.meeting_room_ids.*' => ['integer', Rule::exists('meeting_rooms', 'id')],
            'events.*.notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if (empty($this->input('rooms')) && empty($this->input('events'))) {
                    $validator->errors()->add('rooms', 'Isi minimal satu baris Akomodasi atau Banquet.');
                }
            },
        ];
    }

    public function attributes(): array
    {
        return [
            'company_name' => 'company / nama event',
            'sales_id' => 'sales in charge',
            'rooms.*.room_type_id' => 'type room',
            'rooms.*.check_in' => 'check-in',
            'rooms.*.check_out' => 'check-out',
            'rooms.*.rooms' => 'room req',
            'rooms.*.rate' => 'rate',
            'events.*.event_date' => 'tanggal acara',
            'events.*.start_time' => 'jam mulai',
            'events.*.end_time' => 'jam selesai',
            'events.*.pax' => 'pax',
            'events.*.package_rate' => 'paket rate',
            'events.*.meeting_room_ids' => 'venue',
        ];
    }
}
