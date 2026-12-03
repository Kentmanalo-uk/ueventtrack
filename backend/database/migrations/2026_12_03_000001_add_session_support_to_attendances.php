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
            // Add session field to distinguish morning/afternoon attendance
            $table->enum('session', ['morning', 'afternoon', 'full_day'])->default('full_day')->after('status');
            
            // Add separate check-in/out times for morning and afternoon
            $table->dateTime('morning_check_in')->nullable()->after('check_in_time');
            $table->dateTime('morning_check_out')->nullable()->after('morning_check_in');
            $table->dateTime('afternoon_check_in')->nullable()->after('morning_check_out');
            $table->dateTime('afternoon_check_out')->nullable()->after('afternoon_check_in');
            
            // Add session-specific status
            $table->enum('morning_status', ['present', 'late', 'absent'])->nullable()->after('status');
            $table->enum('afternoon_status', ['present', 'late', 'absent'])->nullable()->after('morning_status');
            
            // Add index for session queries
            $table->index('session');
        });
        
        // Add session support to events table
        Schema::table('events', function (Blueprint $table) {
            // Enable morning/afternoon sessions
            $table->boolean('has_sessions')->default(false)->after('event_type');
            
            // Morning session times
            $table->time('morning_start')->nullable()->after('has_sessions');
            $table->time('morning_end')->nullable()->after('morning_start');
            $table->time('morning_check_in_start')->nullable()->after('morning_end');
            $table->time('morning_check_in_end')->nullable()->after('morning_check_in_start');
            
            // Afternoon session times
            $table->time('afternoon_start')->nullable()->after('morning_check_in_end');
            $table->time('afternoon_end')->nullable()->after('afternoon_start');
            $table->time('afternoon_check_in_start')->nullable()->after('afternoon_end');
            $table->time('afternoon_check_in_end')->nullable()->after('afternoon_check_in_start');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropColumn([
                'session',
                'morning_check_in',
                'morning_check_out',
                'afternoon_check_in',
                'afternoon_check_out',
                'morning_status',
                'afternoon_status',
            ]);
            
            $table->dropIndex(['session']);
        });
        
        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn([
                'has_sessions',
                'morning_start',
                'morning_end',
                'morning_check_in_start',
                'morning_check_in_end',
                'afternoon_start',
                'afternoon_end',
                'afternoon_check_in_start',
                'afternoon_check_in_end',
            ]);
        });
    }
};
