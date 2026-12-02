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
        Schema::table('attendances', function (Blueprint $table) {
            // Continuous monitoring fields
            $table->timestamp('last_seen_at')->nullable()->after('check_out_time');
            $table->integer('presence_checks')->default(0)->after('last_seen_at'); // Count of presence verifications
            $table->integer('absence_warnings')->default(0)->after('presence_checks'); // Count of absence warnings
            $table->boolean('left_early')->default(false)->after('absence_warnings'); // Did student leave before event ended?
            $table->timestamp('left_at')->nullable()->after('left_early'); // When did student leave?
            $table->decimal('attendance_duration_minutes', 8, 2)->nullable()->after('left_at'); // Total time present
            $table->decimal('required_duration_minutes', 8, 2)->nullable()->after('attendance_duration_minutes'); // Required duration
            $table->decimal('attendance_percentage', 5, 2)->nullable()->after('required_duration_minutes'); // % of event attended
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropColumn([
                'last_seen_at',
                'presence_checks',
                'absence_warnings',
                'left_early',
                'left_at',
                'attendance_duration_minutes',
                'required_duration_minutes',
                'attendance_percentage',
            ]);
        });
    }
};
