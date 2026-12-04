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
            // Add missing columns if they don't exist
            if (!Schema::hasColumn('attendances', 'ip_address')) {
                $table->string('ip_address')->nullable()->after('status');
            }
            if (!Schema::hasColumn('attendances', 'user_agent')) {
                $table->text('user_agent')->nullable()->after('ip_address');
            }
            if (!Schema::hasColumn('attendances', 'session')) {
                $table->string('session')->default('full_day')->after('status');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            if (Schema::hasColumn('attendances', 'ip_address')) {
                $table->dropColumn('ip_address');
            }
            if (Schema::hasColumn('attendances', 'user_agent')) {
                $table->dropColumn('user_agent');
            }
            if (Schema::hasColumn('attendances', 'session')) {
                $table->dropColumn('session');
            }
        });
    }
};
