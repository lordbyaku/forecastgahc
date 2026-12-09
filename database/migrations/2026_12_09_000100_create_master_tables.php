<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('meeting_rooms', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->string('floor', 30)->nullable();
            $table->unsignedInteger('capacity_classroom')->nullable();
            $table->unsignedInteger('capacity_theater')->nullable();
            $table->unsignedInteger('capacity_round_table')->nullable();
            $table->string('combinable_with')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('meeting_packages', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->string('description')->nullable();
            $table->decimal('price_per_pax', 15, 2)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('room_types', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->string('code', 20)->nullable();
            $table->decimal('default_rate', 15, 2)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        foreach (['function_types', 'setup_styles', 'segments'] as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->id();
                $table->string('name', 80)->unique();
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        Schema::create('budgets', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('month');
            $table->decimal('room_revenue', 15, 2)->default(0);
            $table->decimal('banquet_revenue', 15, 2)->default(0);
            $table->decimal('outlet_revenue', 15, 2)->default(0);
            $table->decimal('other_revenue', 15, 2)->default(0);
            $table->unsignedInteger('rooms_available')->nullable();
            $table->timestamps();
            $table->unique(['year', 'month']);
        });
    }

    public function down(): void
    {
        foreach (['budgets', 'segments', 'setup_styles', 'function_types', 'room_types', 'meeting_packages', 'meeting_rooms'] as $name) {
            Schema::dropIfExists($name);
        }
    }
};
