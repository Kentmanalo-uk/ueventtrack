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
        Schema::table('fines', function (Blueprint $table) {
            // Academic year and semester tracking
            $table->foreignId('academic_year_id')->nullable()->after('event_id')->constrained('academic_years')->onDelete('set null');
            $table->enum('semester', ['1st', '2nd', 'summer'])->nullable()->after('academic_year_id');
            
            // Discount system
            $table->decimal('original_amount', 8, 2)->nullable()->after('amount'); // Original fine amount before discount
            $table->decimal('discount_amount', 8, 2)->default(0)->after('original_amount'); // Discount applied
            $table->decimal('discount_percentage', 5, 2)->default(0)->after('discount_amount'); // Discount percentage (0-100)
            $table->string('discount_reason')->nullable()->after('discount_percentage'); // Reason for discount
            $table->foreignId('discount_approved_by')->nullable()->after('discount_reason')->constrained('users')->onDelete('set null'); // Admin who approved discount
            $table->timestamp('discount_applied_at')->nullable()->after('discount_approved_by'); // When discount was applied
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('fines', function (Blueprint $table) {
            $table->dropForeign(['academic_year_id']);
            $table->dropForeign(['discount_approved_by']);
            $table->dropColumn([
                'academic_year_id',
                'semester',
                'original_amount',
                'discount_amount',
                'discount_percentage',
                'discount_reason',
                'discount_approved_by',
                'discount_applied_at',
            ]);
        });
    }
};
