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
        Schema::table('events', function (Blueprint $table) {
            // Add check-out window fields for full day and half day events
            $table->time('check_out_start')->nullable()->after('check_in_end');
            $table->time('check_out_end')->nullable()->after('check_out_start');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn(['check_out_start', 'check_out_end']);
        });
    }
};
