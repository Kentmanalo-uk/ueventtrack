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
            $table->string('dynamic_barcode_token', 128)->nullable()->after('status');
            $table->timestamp('dynamic_barcode_expires_at')->nullable()->after('dynamic_barcode_token');
            $table->integer('barcode_refresh_minutes')->default(15)->after('dynamic_barcode_expires_at');
            $table->integer('barcode_scan_count')->default(0)->after('barcode_refresh_minutes');
            
            // Index for fast lookup
            $table->index('dynamic_barcode_token');
            $table->index('dynamic_barcode_expires_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropIndex(['dynamic_barcode_token']);
            $table->dropIndex(['dynamic_barcode_expires_at']);
            $table->dropColumn(['dynamic_barcode_token', 'dynamic_barcode_expires_at', 'barcode_refresh_minutes', 'barcode_scan_count']);
        });
    }
};
