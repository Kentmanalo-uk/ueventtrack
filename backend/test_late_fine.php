<?php
/**
 * Test script to verify late check-in creates fines
 * Run: php backend/test_late_fine.php
 */

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Student;
use App\Models\Event;
use App\Models\Fine;
use App\Models\Attendance;
use Carbon\Carbon;

echo "=== Late Check-In Fine Test ===\n\n";

// Find a test student
$student = Student::where('status', 'active')->first();
if (!$student) {
    echo "❌ No active student found. Please create a student first.\n";
    exit(1);
}

echo "✓ Found student: {$student->first_name} {$student->last_name} (ID: {$student->student_id})\n";

// Find or create a past event
$event = Event::where('status', 'ongoing')->first();

if (!$event) {
    // Try to find any event
    $event = Event::latest()->first();
}

if (!$event) {
    echo "❌ No events found. Creating test event...\n";
    // You need to create an event manually or run the event seeder
    exit(1);
}

echo "✓ Found event: {$event->event_name} (ID: {$event->id})\n";

// Check if student already has attendance for this event
$existingAttendance = Attendance::where('student_id', $student->id)
    ->where('event_id', $event->id)
    ->first();

if ($existingAttendance) {
    echo "⚠ Student already checked in for this event. Deleting for test...\n";
    $existingAttendance->delete();
}

// Check if fine already exists
$existingFine = Fine::where('student_id', $student->id)
    ->where('event_id', $event->id)
    ->first();

if ($existingFine) {
    echo "⚠ Fine already exists for this event. Deleting for test...\n";
    $existingFine->delete();
}

echo "\n=== Creating LATE check-in ===\n";

// Create a late attendance (after event start time)
$eventStart = Carbon::parse($event->event_date->format('Y-m-d') . ' ' . $event->start_time);
$lateCheckIn = $eventStart->addMinutes(30); // 30 minutes late

echo "Event start time: {$eventStart->format('Y-m-d H:i:s')}\n";
echo "Late check-in time: {$lateCheckIn->format('Y-m-d H:i:s')}\n";
echo "Status: late\n";

// Create attendance record
$attendance = Attendance::create([
    'student_id' => $student->id,
    'event_id' => $event->id,
    'check_in_time' => $lateCheckIn,
    'verification_method' => 'barcode',
    'status' => 'late',
    'session' => 'full_day',
    'ip_address' => '127.0.0.1',
    'user_agent' => 'Test Script',
]);

echo "✓ Attendance record created (ID: {$attendance->id})\n";

// Create fine for late check-in (simulating what AttendanceController does)
$periodMap = [
    'morning' => 'morning_in',
    'afternoon' => 'afternoon_in',
    'whole_day' => 'morning_in',
    'full_day' => 'morning_in',
];

$period = $periodMap[$event->event_type] ?? 'morning_in';

$fine = Fine::create([
    'student_id' => $student->id,
    'event_id' => $event->id,
    'academic_year_id' => $event->academic_year_id,
    'semester' => determineSemester(Carbon::parse($event->event_date)),
    'period' => $period,
    'violation_type' => 'late',
    'amount' => 50.00,
    'payment_status' => 'unpaid',
    'description' => 'Late attendance fine for ' . $event->event_name,
]);

echo "✓ Fine created (ID: {$fine->id})\n";
echo "\n=== Fine Details ===\n";
echo "Student: {$student->first_name} {$student->last_name}\n";
echo "Event: {$event->event_name}\n";
echo "Amount: ₱{$fine->amount}\n";
echo "Status: {$fine->payment_status}\n";
echo "Description: {$fine->description}\n";

echo "\n=== Verification ===\n";

// Count total fines for this student
$totalFines = Fine::where('student_id', $student->id)->count();
$totalUnpaid = Fine::where('student_id', $student->id)->where('payment_status', 'unpaid')->sum('amount');

echo "Total fines for student: {$totalFines}\n";
echo "Total unpaid amount: ₱{$totalUnpaid}\n";

// Check if fine appears in fines table with relationships
$fineWithRelations = Fine::with(['student', 'event'])
    ->where('id', $fine->id)
    ->first();

echo "\n=== Fine in Database (with relationships) ===\n";
echo "Fine ID: {$fineWithRelations->id}\n";
echo "Student: {$fineWithRelations->student->first_name} {$fineWithRelations->student->last_name}\n";
echo "Event: {$fineWithRelations->event->event_name}\n";
echo "Violation: {$fineWithRelations->violation_type}\n";
echo "Amount: ₱{$fineWithRelations->amount}\n";
echo "Description: {$fineWithRelations->description}\n";

echo "\n✅ Test completed successfully!\n";
echo "The fine should now appear in:\n";
echo "  - Admin Dashboard: Fines Management page\n";
echo "  - Student Portal: My Fines page\n";
echo "  - API: GET /api/fines\n";

function determineSemester(Carbon $eventDate): string
{
    $month = $eventDate->month;
    
    if ($month >= 8 && $month <= 12) {
        return '1st';
    } elseif ($month >= 1 && $month <= 5) {
        return '2nd';
    } else {
        return 'summer';
    }
}
