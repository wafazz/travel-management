<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('packages', function (Blueprint $table) {
            $table->id();
            $table->string('type'); // umrah, flight, hotel, tour
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->decimal('price', 12, 2)->default(0);
            $table->string('image')->nullable();
            $table->decimal('commission_override_pct', 5, 2)->nullable(); // overrides tier % when set
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('type');
        });

        Schema::create('package_umrah', function (Blueprint $table) {
            $table->foreignId('package_id')->primary()->constrained()->cascadeOnDelete();
            $table->date('departure_date')->nullable();
            $table->date('return_date')->nullable();
            $table->string('airline')->nullable();
            $table->string('hotel_makkah')->nullable();
            $table->string('hotel_madinah')->nullable();
            $table->unsignedInteger('nights')->nullable();
        });

        Schema::create('package_flight', function (Blueprint $table) {
            $table->foreignId('package_id')->primary()->constrained()->cascadeOnDelete();
            $table->string('origin')->nullable();
            $table->string('destination')->nullable();
            $table->string('airline')->nullable();
            $table->dateTime('depart_at')->nullable();
            $table->dateTime('return_at')->nullable();
            $table->unsignedInteger('baggage_kg')->nullable();
        });

        Schema::create('package_hotel', function (Blueprint $table) {
            $table->foreignId('package_id')->primary()->constrained()->cascadeOnDelete();
            $table->string('hotel_name')->nullable();
            $table->string('location')->nullable();
            $table->date('check_in')->nullable();
            $table->date('check_out')->nullable();
            $table->string('room_type')->nullable();
            $table->unsignedTinyInteger('star_rating')->nullable();
        });

        Schema::create('package_tour', function (Blueprint $table) {
            $table->foreignId('package_id')->primary()->constrained()->cascadeOnDelete();
            $table->string('destination')->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->unsignedInteger('duration_days')->nullable();
            $table->text('itinerary')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('package_tour');
        Schema::dropIfExists('package_hotel');
        Schema::dropIfExists('package_flight');
        Schema::dropIfExists('package_umrah');
        Schema::dropIfExists('packages');
    }
};
