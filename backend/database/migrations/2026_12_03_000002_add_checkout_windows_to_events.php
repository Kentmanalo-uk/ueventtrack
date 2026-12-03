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
            // Add check-out window fields for morning session
            $table->time('morning_check_out_start')->nullable()->after('morning_check_in_end');
            $table->time('morning_check_out_end')->nullable()->after('morning_check_out_start');
            
            // Add check-out window fields for afternoon session
            $table->time('afternoon_check_out_start')->nullable()->after('afternoon_check_in_end');
            $table->time('afternoon_check_out_end')->nullable()->after('afternoon_check_out_start');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn([
                'morning_check_out_start',
                'morning_check_out_end',
                'afternoon_check_out_start',
                'afternoon_check_out_end',
            ]);
        });
    }
};
