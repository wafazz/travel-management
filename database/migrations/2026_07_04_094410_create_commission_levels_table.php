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
        // Row count = number of layers the commission cascade pays (admin-controlled).
        Schema::create('commission_levels', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('level')->unique(); // 1 = direct seller, 2 = upline...
            $table->decimal('percent', 5, 2);            // e.g. 8.00
            $table->string('label')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('commission_levels');
    }
};
