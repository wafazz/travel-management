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
        Schema::table('agents', function (Blueprint $table) {
            $table->string('kyc_document')->nullable()->after('kyc_status');
            $table->string('kyc_note')->nullable()->after('kyc_document');
            $table->timestamp('kyc_submitted_at')->nullable()->after('kyc_note');
        });
    }

    public function down(): void
    {
        Schema::table('agents', function (Blueprint $table) {
            $table->dropColumn(['kyc_document', 'kyc_note', 'kyc_submitted_at']);
        });
    }
};
