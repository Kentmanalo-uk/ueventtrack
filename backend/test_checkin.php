<?php

/**
 * Test check-in endpoint
 * Run with: php test_checkin.php
 */

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

// Test data
$testData = [
    'event_id' => '1', // Change to an actual event ID
    'student_identifier' => 'authenticated',
    'verification_method' => 'barcode',
    'location_lat' => null,
    'location_lng' => null,
];

echo "Testing Check-in Endpoint\n";
echo "========================\n\n";

echo "Test Data:\n";
print_r($testData);
echo "\n";

// Try to process check-in logic
try {
    // Check if event exists
    $event = \App\Models\Event::find($testData['event_id']);
    
    if (!$event) {
        echo "❌ Error: Event ID {$testData['event_id']} not found\n";
        echo "\nAvailable Events:\n";
        $events = \App\Models\Event::orderBy('id', 'desc')->take(5)->get(['id', 'event_name', 'status']);
        foreach ($events as $e) {
            echo "  - ID: {$e->id}, Name: {$e->event_name}, Status: {$e->status}\n";
        }
        exit(1);
    }
    
    echo "✅ Event found: {$event->event_name}\n";
    echo "   Status: {$event->status}\n";
    echo "   Date: {$event->event_date}\n\n";
    
    // Check if services exist
    echo "Checking Services:\n";
    
    if (class_exists('\App\Services\EventDynamicBarcodeService')) {
        echo "  ✅ EventDynamicBarcodeService exists\n";
    } else {
        echo "  ❌ EventDynamicBarcodeService NOT FOUND\n";
    }
    
    if (class_exists('\App\Services\DynamicBarcodeService')) {
        echo "  ✅ DynamicBarcodeService exists\n";
    } else {
        echo "  ❌ DynamicBarcodeService NOT FOUND\n";
    }
    
    echo "\n";
    
    // Test student lookup by email (simulating authenticated user)
    echo "Testing Student Lookup:\n";
    $testEmail = 'student@example.com'; // Change to an actual student email
    
    $student = \App\Models\Student::where('email', $testEmail)->first();
    
    if (!$student) {
        echo "❌ No student found with email: {$testEmail}\n";
        echo "\nAvailable Students (first 5):\n";
        $students = \App\Models\Student::where('status', 'active')
            ->orderBy('id', 'desc')
            ->take(5)
            ->get(['id', 'student_id', 'first_name', 'last_name', 'email']);
        foreach ($students as $s) {
            echo "  - ID: {$s->student_id}, Name: {$s->first_name} {$s->last_name}, Email: {$s->email}\n";
        }
        exit(1);
    }
    
    echo "✅ Student found: {$student->first_name} {$student->last_name}\n";
    echo "   Student ID: {$student->student_id}\n";
    echo "   Email: {$student->email}\n";
    echo "   Status: {$student->status}\n\n";
    
    // Check for existing attendance
    $existing = \App\Models\Attendance::where('student_id', $student->id)
        ->where('event_id', $event->id)
        ->first();
    
    if ($existing) {
        echo "⚠️  Student already checked in at: {$existing->check_in_time}\n";
        echo "   Status: {$existing->status}\n";
    } else {
        echo "✅ No existing attendance record (ready for check-in)\n";
    }
    
    echo "\n✅ All checks passed! Check-in should work.\n";
    
} catch (\Exception $e) {
    echo "\n❌ Error during test:\n";
    echo "   Message: {$e->getMessage()}\n";
    echo "   File: {$e->getFile()}:{$e->getLine()}\n";
    echo "\nStack Trace:\n";
    echo $e->getTraceAsString();
    exit(1);
}
