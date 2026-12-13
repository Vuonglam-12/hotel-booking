<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('flight_airlines', function (Blueprint $t) {
            $t->id(); $t->string('code', 3)->unique(); $t->string('name', 150);
            $t->string('website_url', 500); $t->string('booking_url', 500); $t->timestamps();
        });
        Schema::create('flight_airports', function (Blueprint $t) {
            $t->id(); $t->string('code', 3)->unique(); $t->string('name', 180); $t->string('city', 100);
            $t->string('timezone', 80); $t->timestamps();
        });
        Schema::create('flight_inventory_lock', function (Blueprint $t) { $t->unsignedInteger('id')->primary(); });
        DB::table('flight_inventory_lock')->insert(['id' => 1]);
        Schema::create('flight_schedule_checks', function (Blueprint $t) {
            $t->id(); $t->foreignId('airline_id')->constrained('flight_airlines');
            $t->foreignId('origin_id')->constrained('flight_airports'); $t->foreignId('destination_id')->constrained('flight_airports');
            $t->date('flight_date'); $t->string('status', 20); $t->string('source_url', 1000); $t->dateTime('checked_at');
            $t->unique(['airline_id', 'origin_id', 'destination_id', 'flight_date'], 'flight_checks_scope_unique');
        });
        Schema::create('flight_segments', function (Blueprint $t) {
            $t->id(); $t->foreignId('airline_id')->constrained('flight_airlines');
            $t->foreignId('origin_id')->constrained('flight_airports'); $t->foreignId('destination_id')->constrained('flight_airports');
            $t->string('flight_number', 12); $t->date('flight_date');
            $t->date('departure_date');
            $t->dateTime('departure_at'); $t->dateTime('arrival_at');
            $t->string('departure_terminal', 30)->nullable(); $t->string('arrival_terminal', 30)->nullable();
            $t->string('status', 20)->default('scheduled'); $t->string('source_url', 1000); $t->dateTime('checked_at');
            $t->unsignedInteger('revision')->default(1); $t->unsignedBigInteger('demo_price')->nullable();
            $t->unsignedInteger('demo_capacity')->default(0); $t->unsignedInteger('demo_reserved')->default(0); $t->timestamps();
            $t->unique(['airline_id', 'flight_number', 'flight_date', 'origin_id'], 'flight_segment_identity_unique');
            $t->index(['origin_id', 'destination_id', 'departure_date'], 'flight_segment_search');
        });
        Schema::create('flight_demo_itineraries', function (Blueprint $t) {
            $t->id(); $t->string('name', 180); $t->boolean('active')->default(true); $t->timestamps();
        });
        Schema::create('flight_itinerary_legs', function (Blueprint $t) {
            $t->id(); $t->foreignId('itinerary_id')->constrained('flight_demo_itineraries');
            $t->foreignId('segment_id')->constrained('flight_segments'); $t->unsignedSmallInteger('position');
            $t->unique(['itinerary_id', 'position']); $t->unique(['itinerary_id', 'segment_id']);
        });
        Schema::create('flight_bookings', function (Blueprint $t) {
            $t->id(); $t->string('reference', 24)->unique(); $t->integer('customer_id')->index();
            $t->foreign('customer_id')->references('id')->on('customer');
            $t->uuid('request_id'); $t->string('request_hash', 64); $t->string('status', 20)->default('held');
            $t->string('payment_status', 20)->default('pending'); $t->unsignedBigInteger('total');
            $t->unsignedSmallInteger('seat_count'); $t->json('passengers'); $t->json('guest_counts');
            $t->string('contact_email', 150); $t->string('contact_phone', 30);
            $t->dateTime('expires_at')->index(); $t->boolean('schedule_affected')->default(false); $t->timestamps();
            $t->unique(['customer_id', 'request_id']);
        });
        Schema::create('flight_booking_legs', function (Blueprint $t) {
            $t->id(); $t->foreignId('booking_id')->constrained('flight_bookings');
            $t->foreignId('segment_id')->constrained('flight_segments'); $t->string('direction', 12);
            $t->unsignedSmallInteger('position'); $t->json('snapshot');
            $t->unique(['booking_id', 'segment_id']);
        });
        Schema::create('flight_payments', function (Blueprint $t) {
            $t->id(); $t->foreignId('booking_id')->unique()->constrained('flight_bookings');
            $t->string('method', 20)->default('demo'); $t->string('status', 20)->default('pending');
            $t->unsignedBigInteger('amount'); $t->uuid('event_id')->nullable()->unique(); $t->dateTime('paid_at')->nullable(); $t->timestamps();
        });
        Schema::create('flight_schedule_changes', function (Blueprint $t) {
            $t->id(); $t->foreignId('segment_id')->constrained('flight_segments');
            $t->integer('admin_id')->nullable(); $t->json('before'); $t->json('after'); $t->dateTime('created_at');
        });
    }

    public function down(): void
    {
        foreach (['flight_schedule_changes', 'flight_payments', 'flight_booking_legs', 'flight_bookings', 'flight_itinerary_legs', 'flight_demo_itineraries', 'flight_segments', 'flight_schedule_checks', 'flight_inventory_lock', 'flight_airports', 'flight_airlines'] as $table) Schema::dropIfExists($table);
    }
};
