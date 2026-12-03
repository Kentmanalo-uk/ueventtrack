<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "=== Generating Fines for Late Attendances ===\n\n";

// Get all late attendances that don't have fines yet
$lateAttendances = \App\Models\Attendance::where('status', 'late')
    ->with(['student', 'event'])
    ->get();

echo "Found {$lateAttendances->count()} late attendances\n\n";

$created = 0;
$skipped = 0;
$errors = 0;

foreach ($lateAttendances as $attendance) {
    try {
        // Check if fine already exists for this attendance
        $existingFine = \App\Models\Fine::where('student_id', $attendance->student_id)
            ->where('event_id', $attendance->event_id)
            ->where('violation_type', 'late')
            ->first();
        
        if ($existingFine) {
            echo "⏭️  Skipped: {$attendance->student->first_name} {$attendance->student->last_name} - {$attendance->event->event_name} (fine already exists)\n";
            $skipped++;
            continue;
        }

        // Determine semester based on event date
        $eventDate = \Carbon\Carbon::parse($attendance->event->event_date);
        $month = $eventDate->month;
        
        if ($month >= 8 && $month <= 12) {
            $semester = '1st';
        } elseif ($month >= 1 && $month <= 5) {
            $semester = '2nd';
        } else {
            $semester = 'summer';
        }

        // Create fine
        $fine = \App\Models\Fine::create([
            'student_id' => $attendance->student_id,
            'event_id' => $attendance->event_id,
            'academic_year_id' => $attendance->event->academic_year_id,
            'semester' => $semester,
            'period' => $attendance->event->event_type ?? 'whole_day',
            'violation_type' => 'late',
            'amount' => 25.00,
            'payment_status' => 'unpaid',
        ]);

        echo "✅ Created fine: {$attendance->student->first_name} {$attendance->student->last_name} - {$attendance->event->event_name} (₱25.00)\n";
        $created++;
        
    } catch (\Exception $e) {
        echo "❌ Error: {$attendance->student->first_name} {$attendance->student->last_name} - {$e->getMessage()}\n";
        $errors++;
    }
}

echo "\n=== Summary ===\n";
echo "✅ Created: {$created} fines\n";
echo "⏭️  Skipped: {$skipped} fines (already exist)\n";
echo "❌ Errors: {$errors}\n";
echo "\n";

// Show statistics
$totalLateFines = \App\Models\Fine::where('violation_type', 'late')->count();
$totalUnpaid = \App\Models\Fine::where('violation_type', 'late')->where('payment_status', 'unpaid')->sum('amount');
$totalPaid = \App\Models\Fine::where('violation_type', 'late')->where('payment_status', 'paid')->sum('amount');
$totalWaived = \App\Models\Fine::where('violation_type', 'late')->where('payment_status', 'waived')->sum('amount');

echo "=== Final Statistics ===\n";
echo "Total Late Fines: {$totalLateFines}\n";
echo "Unpaid: ₱{$totalUnpaid}\n";
echo "Paid: ₱{$totalPaid}\n";
echo "Waived: ₱{$totalWaived}\n";
echo "\n✨ Done! Fines should now appear on the Fines page.\n";
