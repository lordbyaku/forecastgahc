<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('company_name', 150);
            $table->foreignId('segment_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('sales_id')->constrained('users')->restrictOnDelete();
            $table->string('contact_name', 100)->nullable();
            $table->string('contact_phone', 40)->nullable();
            $table->string('status', 20)->default('inquiry')->index(); // inquiry|lead|tentative|confirm|cancel
            $table->date('cut_off_date')->nullable();
            $table->string('cancel_reason')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('booking_rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('room_type_id')->constrained()->restrictOnDelete();
            $table->date('check_in')->index();
            $table->date('check_out');
            $table->unsignedInteger('rooms');
            $table->decimal('rate', 15, 2);
            $table->unsignedInteger('room_nights');
            $table->decimal('revenue', 15, 2);
            $table->timestamps();
        });

        Schema::create('booking_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->date('event_date')->index();
            $table->time('start_time');
            $table->time('end_time');
            $table->foreignId('function_type_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('meeting_package_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('setup_style_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('pax')->default(0);
            $table->decimal('package_rate', 15, 2)->default(0);
            $table->boolean('meal_lunch')->default(false);
            $table->boolean('meal_dinner')->default(false);
            $table->boolean('meal_coffee_break')->default(false);
            $table->decimal('revenue', 15, 2)->default(0);
            $table->string('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('booking_event_meeting_room', function (Blueprint $table) {
            $table->foreignId('booking_event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('meeting_room_id')->constrained()->restrictOnDelete();
            $table->primary(['booking_event_id', 'meeting_room_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_event_meeting_room');
        Schema::dropIfExists('booking_events');
        Schema::dropIfExists('booking_rooms');
        Schema::dropIfExists('bookings');
    }
};
