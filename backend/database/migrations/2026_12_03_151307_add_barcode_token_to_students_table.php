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
        Schema::table('students', function (Blueprint $table) {
            $table->string('barcode_token', 64)->nullable()->after('barcode');
            $table->timestamp('barcode_token_expires_at')->nullable()->after('barcode_token');
            $table->integer('barcode_scan_count')->default(0)->after('barcode_token_expires_at');
            
            // Index for fast token lookup
            $table->index('barcode_token');
            $table->index('barcode_token_expires_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropIndex(['barcode_token']);
            $table->dropIndex(['barcode_token_expires_at']);
            $table->dropColumn(['barcode_token', 'barcode_token_expires_at', 'barcode_scan_count']);
        });
    }
};
