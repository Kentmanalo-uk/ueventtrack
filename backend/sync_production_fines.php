<?php

/**
 * Production Fines Sync Script
 * 
 * This script syncs the Fines page with actual late attendances from production.
 * It will create fines for all students who have "late" status in attendance logs.
 * 
 * Usage: php sync_production_fines.php
 */

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "╔══════════════════════════════════════════════════════════════╗\n";
echo "║      PRODUCTION FINES SYNC - Late Attendance Fines           ║\n";
echo "╚══════════════════════════════════════════════════════════════╝\n\n";

// Step 1: Get all late attendances from production
echo "📊 Step 1: Fetching late attendances from database...\n";
$lateAttendances = \App\Models\Attendance::where('status', 'late')
    ->with(['student', 'event'])
    ->orderBy('check_in_time', 'desc')
    ->get();

echo "✅ Found {$lateAttendances->count()} late attendance records\n\n";

if ($lateAttendances->count() === 0) {
    echo "⚠️  No late attendances found. Nothing to sync.\n";
    exit(0);
}

// Step 2: Display late students
echo "📋 Late Students in Production:\n";
echo str_repeat("─", 80) . "\n";
printf("%-25s %-15s %-30s %-15s\n", "STUDENT NAME", "COURSE", "EVENT", "DATE");
echo str_repeat("─", 80) . "\n";

foreach ($lateAttendances->take(10) as $att) {
    $studentName = $att->student->first_name . ' ' . $att->student->last_name;
    $course = $att->student->course ?? 'N/A';
    $eventName = substr($att->event->event_name, 0, 28);
    $date = \Carbon\Carbon::parse($att->check_in_time)->format('M d, Y');
    
    printf("%-25s %-15s %-30s %-15s\n", 
        substr($studentName, 0, 24),
        $course,
        $eventName,
        $date
    );
}

if ($lateAttendances->count() > 10) {
    echo "... and " . ($lateAttendances->count() - 10) . " more\n";
}
echo str_repeat("─", 80) . "\n\n";

// Step 3: Ask for confirmation (can be skipped for automated deployment)
echo "🔄 Step 2: Creating fines for late students...\n\n";

$created = 0;
$skipped = 0;
$errors = 0;
$errorMessages = [];

foreach ($lateAttendances as $attendance) {
    try {
        // Check if fine already exists
        $existingFine = \App\Models\Fine::where('student_id', $attendance->student_id)
            ->where('event_id', $attendance->event_id)
            ->where('violation_type', 'late')
            ->first();
        
        if ($existingFine) {
            $skipped++;
            continue;
        }

        // Check if student and event exist
        if (!$attendance->student || !$attendance->event) {
            $errors++;
            $errorMessages[] = "Missing student or event data for attendance ID: {$attendance->id}";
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
            'notes' => 'Auto-generated from late attendance on ' . $eventDate->format('M d, Y'),
        ]);

        $studentName = $attendance->student->first_name . ' ' . $attendance->student->last_name;
        $eventName = $attendance->event->event_name;
        
        echo "✅ {$studentName} - {$eventName} (₱25.00)\n";
        $created++;
        
    } catch (\Exception $e) {
        $errors++;
        $errorMessages[] = "Error creating fine for attendance ID {$attendance->id}: " . $e->getMessage();
    }
}

echo "\n";
echo "╔══════════════════════════════════════════════════════════════╗\n";
echo "║                      SYNC SUMMARY                             ║\n";
echo "╚══════════════════════════════════════════════════════════════╝\n\n";

echo "✅ Successfully Created: {$created} fines\n";
echo "⏭️  Already Existed: {$skipped} fines\n";
echo "❌ Errors: {$errors}\n\n";

if (!empty($errorMessages)) {
    echo "⚠️  Error Details:\n";
    foreach ($errorMessages as $msg) {
        echo "   - {$msg}\n";
    }
    echo "\n";
}

// Step 4: Display final statistics
echo "📊 FINAL FINES STATISTICS:\n";
echo str_repeat("─", 60) . "\n";

$totalLateFines = \App\Models\Fine::where('violation_type', 'late')->count();
$unpaidCount = \App\Models\Fine::where('violation_type', 'late')->where('payment_status', 'unpaid')->count();
$paidCount = \App\Models\Fine::where('violation_type', 'late')->where('payment_status', 'paid')->count();
$waivedCount = \App\Models\Fine::where('violation_type', 'late')->where('payment_status', 'waived')->count();

$totalUnpaid = \App\Models\Fine::where('violation_type', 'late')->where('payment_status', 'unpaid')->sum('amount');
$totalPaid = \App\Models\Fine::where('violation_type', 'late')->where('payment_status', 'paid')->sum('amount');
$totalWaived = \App\Models\Fine::where('violation_type', 'late')->where('payment_status', 'waived')->sum('amount');
$totalAmount = $totalUnpaid + $totalPaid + $totalWaived;

echo "Total Late Fines in System: {$totalLateFines}\n\n";

echo "By Status:\n";
echo "  • Unpaid:  {$unpaidCount} fines = ₱" . number_format($totalUnpaid, 2) . "\n";
echo "  • Paid:    {$paidCount} fines = ₱" . number_format($totalPaid, 2) . "\n";
echo "  • Waived:  {$waivedCount} fines = ₱" . number_format($totalWaived, 2) . "\n";
echo "  ───────────────────────────────────────\n";
echo "  • TOTAL:   {$totalLateFines} fines = ₱" . number_format($totalAmount, 2) . "\n";
echo str_repeat("─", 60) . "\n\n";

// Step 5: Show sample fines
echo "📋 Sample Fines Created:\n";
echo str_repeat("─", 80) . "\n";

$sampleFines = \App\Models\Fine::with(['student', 'event'])
    ->where('violation_type', 'late')
    ->latest()
    ->take(5)
    ->get();

printf("%-25s %-30s %-10s %-10s\n", "STUDENT", "EVENT", "AMOUNT", "STATUS");
echo str_repeat("─", 80) . "\n";

foreach ($sampleFines as $fine) {
    $studentName = $fine->student->first_name . ' ' . $fine->student->last_name;
    $eventName = substr($fine->event->event_name, 0, 28);
    $amount = "₱" . number_format($fine->amount, 2);
    $status = strtoupper($fine->payment_status);
    
    printf("%-25s %-30s %-10s %-10s\n",
        substr($studentName, 0, 24),
        $eventName,
        $amount,
        $status
    );
}

echo str_repeat("─", 80) . "\n\n";

echo "✨ SYNC COMPLETE!\n\n";
echo "🌐 Visit: https://ueventtrack.online/fines\n";
echo "   The fines page should now show all late students with their fines.\n\n";
echo "📌 Next Steps:\n";
echo "   1. Clear browser cache (Ctrl+Shift+Delete)\n";
echo "   2. Refresh the fines page\n";
echo "   3. Verify statistics cards show correct amounts\n";
echo "   4. Verify table displays all late students\n\n";

echo "✅ Done!\n";
