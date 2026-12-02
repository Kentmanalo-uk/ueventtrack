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
        Schema::create('presence_checks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attendance_id')->constrained('attendances')->onDelete('cascade');
            $table->foreignId('student_id')->constrained('students')->onDelete('cascade');
            $table->foreignId('event_id')->constrained('events')->onDelete('cascade');
            $table->timestamp('checked_at');
            $table->enum('verification_method', ['barcode', 'facial', 'manual', 'auto'])->default('auto');
            $table->enum('status', ['present', 'absent', 'warning'])->default('present');
            $table->double('location_lat')->nullable();
            $table->double('location_lng')->nullable();
            $table->boolean('location_verified')->default(false);
            $table->text('notes')->nullable();
            $table->timestamps();

            // Indexes for performance
            $table->index(['event_id', 'checked_at']);
            $table->index(['student_id', 'checked_at']);
            $table->index('checked_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('presence_checks');
    }
};
