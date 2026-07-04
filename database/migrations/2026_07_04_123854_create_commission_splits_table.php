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
        Schema::create('commission_splits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('commission_run_id')->constrained()->cascadeOnDelete();
            $table->foreignId('agent_id')->nullable()->constrained('agents')->nullOnDelete(); // null when beneficiary = hq
            $table->string('beneficiary')->default('agent'); // agent, hq
            $table->unsignedInteger('level');   // which cascade level this row represents
            $table->decimal('percent', 5, 2);   // SNAPSHOT of the level percent at calc time
            $table->decimal('amount', 12, 2);   // may be negative on a reversal
            $table->boolean('is_reversal')->default(false);
            $table->timestamps();

            $table->index('agent_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('commission_splits');
    }
};
