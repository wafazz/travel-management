<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // A payment ATTEMPT (bank upload awaiting verify, or a gateway session).
        // Becomes a confirmed `payments` row only when verified/callback-confirmed.
        Schema::create('payment_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->string('channel'); // manual_bank, toyyibpay, bayarcash
            $table->string('status')->default('pending'); // pending, confirmed, rejected, failed
            $table->string('reference')->nullable(); // bill code / customer transfer ref
            $table->string('proof_path')->nullable();
            $table->json('payload')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();

            $table->index(['booking_id', 'status']);
            $table->index('reference');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payment_attempts');
    }
};
