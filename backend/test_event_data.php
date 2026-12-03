<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

// Get first event with relationships
$event = \App\Models\Event::with(['organizer', 'attendances.student'])->first();

if (!$event) {
    echo "No events found!\n";
    exit;
}

echo "Event: {$event->event_name}\n";
echo "Attendances count: {$event->attendances->count()}\n\n";

if ($event->attendances->count() > 0) {
    echo "First 3 attendances:\n";
    foreach ($event->attendances->take(3) as $attendance) {
        echo "- ID: {$attendance->id}\n";
        echo "  Student ID: {$attendance->student_id}\n";
        
        if ($attendance->student) {
            echo "  Student Name: {$attendance->student->first_name} {$attendance->student->last_name}\n";
            echo "  Course: {$attendance->student->course}\n";
            echo "  Year Level: {$attendance->student->year_level}\n";
        } else {
            echo "  Student: NULL (not loaded or doesn't exist)\n";
        }
        echo "\n";
    }
} else {
    echo "No attendances found for this event.\n";
}

// Check students table
$studentsCount = \App\Models\Student::count();
echo "\nTotal students in database: {$studentsCount}\n";

if ($studentsCount > 0) {
    $firstStudent = \App\Models\Student::first();
    echo "First student: {$firstStudent->first_name} {$firstStudent->last_name} - Course: {$firstStudent->course}\n";
}
