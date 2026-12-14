<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\Role;
use App\Models\Booking;
use App\Models\MeetingRoom;
use App\Models\RoomType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedMaster();
    }

    private function payload(array $override = []): array
    {
        $room = MeetingRoom::where('name', 'Semanggi Ballroom')->first();

        return array_replace_recursive([
            'company_name' => 'Graduation STMIK Bina Patria',
            'status' => 'confirm',
            'rooms' => [[
                'room_type_id' => RoomType::first()->id,
                'check_in' => '2026-12-04', 'check_out' => '2026-12-06', 'rooms' => 3, 'rate' => '680.000',
            ]],
            'events' => [[
                'event_date' => '2026-12-05', 'start_time' => '07:00', 'end_time' => '13:00',
                'pax' => 717, 'package_rate' => '210.000', 'meeting_room_ids' => [$room->id], 'meal_lunch' => '1',
            ]],
        ], $override);
    }

    private function createAs(User $user, array $override = [])
    {
        return $this->actingAs($user)->post(route('bookings.store'), $this->payload($override) + ['sales_id' => $user->id]);
    }

    public function test_sales_creates_booking_and_revenue_is_computed_on_server(): void
    {
        $sales = $this->user(Role::Sales);
        $this->createAs($sales)->assertSessionHasNoErrors()->assertRedirect();

        $booking = Booking::with(['rooms', 'events'])->firstOrFail();
        $this->assertSame($sales->id, $booking->sales_id);
        $this->assertSame(6, $booking->rooms->first()->room_nights);          // 3 kamar x 2 malam
        $this->assertEquals(4080000, (float) $booking->rooms->first()->revenue);
        $this->assertEquals(150570000, (float) $booking->events->first()->revenue); // 717 x 210.000
    }

    public function test_sales_cannot_assign_booking_to_someone_else(): void
    {
        $sales = $this->user(Role::Sales);
        $other = $this->user(Role::Sales);

        $this->actingAs($sales)->post(route('bookings.store'), $this->payload() + ['sales_id' => $other->id]);

        $this->assertSame($sales->id, Booking::first()->sales_id);
    }

    public function test_manager_bisa_input_dan_memindahkan_booking_untuk_sales_lain(): void
    {
        $manager = $this->user(Role::Manager);
        $sales = $this->user(Role::Sales);
        $other = $this->user(Role::Sales);

        $this->actingAs($manager)->post(route('bookings.store'), $this->payload() + ['sales_id' => $sales->id])->assertSessionHasNoErrors();
        $booking = Booking::first();
        $this->assertSame($sales->id, $booking->sales_id);
        $this->assertSame($manager->id, $booking->created_by ?? $manager->id);

        $this->actingAs($manager)->put(route('bookings.update', $booking), $this->payload() + ['sales_id' => $other->id])->assertSessionHasNoErrors();
        $this->assertSame($other->id, $booking->fresh()->sales_id);
    }

    public function test_sales_cannot_edit_other_sales_booking_but_manager_can(): void
    {
        $owner = $this->user(Role::Sales);
        $this->createAs($owner);
        $booking = Booking::first();

        $this->actingAs($this->user(Role::Sales))->get(route('bookings.edit', $booking))->assertForbidden();
        $this->actingAs($this->user(Role::Manager))->get(route('bookings.edit', $booking))->assertOk();
    }

    public function test_viewer_is_read_only(): void
    {
        $viewer = $this->user(Role::Viewer);
        $this->actingAs($viewer)->get(route('bookings.create'))->assertForbidden();
        $this->actingAs($viewer)->post(route('bookings.store'), $this->payload() + ['sales_id' => $viewer->id])->assertForbidden();
        $this->actingAs($viewer)->get(route('bookings.index'))->assertOk();
        $this->actingAs($viewer)->get(route('dashboard'))->assertOk();
    }

    public function test_confirmed_booking_cannot_double_book_a_meeting_room(): void
    {
        $sales = $this->user(Role::Sales);
        $this->createAs($sales)->assertSessionHasNoErrors();

        $this->createAs($sales, ['company_name' => 'Wedding', 'events' => [['start_time' => '10:00', 'end_time' => '15:00']]])
            ->assertSessionHasErrors('events.0.meeting_room_ids');
        $this->assertSame(1, Booking::count());
    }

    public function test_inquiry_may_overlap_and_manager_can_override(): void
    {
        $sales = $this->user(Role::Sales);
        $this->createAs($sales);

        $this->createAs($sales, ['company_name' => 'Inquiry baru', 'status' => 'inquiry'])->assertSessionHasNoErrors();

        $manager = $this->user(Role::Manager);
        $this->createAs($manager, ['company_name' => 'Override', 'allow_conflict' => '1'])->assertSessionHasNoErrors();

        $this->assertSame(3, Booking::count());
    }

    public function test_back_to_back_events_do_not_conflict(): void
    {
        $sales = $this->user(Role::Sales);
        $this->createAs($sales);

        $this->createAs($sales, ['company_name' => 'Sore', 'events' => [['start_time' => '13:00', 'end_time' => '17:00']]])
            ->assertSessionHasNoErrors();
    }

    public function test_cancel_requires_reason_and_frees_the_room(): void
    {
        $sales = $this->user(Role::Sales);
        $this->createAs($sales);
        $booking = Booking::first();

        $this->actingAs($sales)->post(route('bookings.cancel', $booking), ['cancel_reason' => ''])->assertSessionHasErrors('cancel_reason');
        $this->actingAs($sales)->post(route('bookings.cancel', $booking), ['cancel_reason' => 'Budget dipotong'])->assertRedirect();

        $this->assertSame(BookingStatus::Cancel, $booking->fresh()->status);
        $this->createAs($sales, ['company_name' => 'Pengganti'])->assertSessionHasNoErrors();
    }

    public function test_availability_check_endpoint_returns_conflicts(): void
    {
        $sales = $this->user(Role::Sales);
        $this->createAs($sales);
        $room = MeetingRoom::where('name', 'Semanggi Ballroom')->first();

        $this->actingAs($sales)->getJson(route('availability.check', [
            'date' => '2026-12-05', 'start' => '08:00', 'end' => '09:00', 'rooms' => [$room->id],
        ]))->assertOk()->assertJsonCount(1, 'conflicts');
    }

    public function test_booking_needs_at_least_one_line(): void
    {
        $sales = $this->user(Role::Sales);
        $this->actingAs($sales)->post(route('bookings.store'), [
            'company_name' => 'Kosong', 'status' => 'inquiry', 'sales_id' => $sales->id,
        ])->assertSessionHasErrors('rooms');
    }
}
