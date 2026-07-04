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
        // Closure table: one row per (ancestor, descendant) pair, incl. self (depth 0).
        // Enables fetching an agent's full upline chain of arbitrary length in one query.
        Schema::create('agent_tree', function (Blueprint $table) {
            $table->foreignId('ancestor_id')->constrained('agents')->cascadeOnDelete();
            $table->foreignId('descendant_id')->constrained('agents')->cascadeOnDelete();
            $table->unsignedInteger('depth'); // 0 = self, 1 = direct sponsor, 2 = grand-sponsor...

            $table->primary(['ancestor_id', 'descendant_id']);
            $table->index(['descendant_id', 'depth']); // upline lookup
            $table->index(['ancestor_id', 'depth']);   // downline lookup
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('agent_tree');
    }
};
