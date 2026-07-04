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
        // Append-only ledger. Two buckets per wallet: pending + available.
        // agent_id NULL = the HQ wallet (orphan commission lands here).
        Schema::create('wallet_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agent_id')->nullable()->constrained('agents')->cascadeOnDelete();
            $table->string('type'); // earn_pending, mature, withdraw_hold, withdraw_refund, clawback
            $table->decimal('pending_delta', 14, 2)->default(0);
            $table->decimal('available_delta', 14, 2)->default(0);
            $table->decimal('pending_after', 14, 2);
            $table->decimal('available_after', 14, 2);
            $table->string('reference_type')->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->timestamp('mature_at')->nullable();
            $table->boolean('matured')->default(false);
            $table->string('description')->nullable();
            $table->timestamps();

            $table->index('agent_id');
            $table->index(['type', 'matured', 'mature_at']);
            $table->index(['reference_type', 'reference_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('wallet_transactions');
    }
};
