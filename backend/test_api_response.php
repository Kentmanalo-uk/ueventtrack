<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

// Simulate the EventController show method
$id = 27; // The event ID from seeder
$event = \App\Models\Event::with(['organizer', 'attendances.student'])->find($id);

if (!$event) {
    echo "Event not found!\n";
    exit;
}

$attendanceCounts = [
    'total' => $event->attendances->count(),
    'present' => $event->attendances->where('status', 'present')->count(),
    'late' => $event->attendances->where('status', 'late')->count(),
];

$response = [
    'event' => $event->toArray(),
    'attendanceCounts' => $attendanceCounts,
];

// Pretty print the first attendance with student data
echo "Event: {$event->event_name}\n\n";
echo "Attendances Count: {$attendanceCounts['total']}\n\n";

if (isset($response['event']['attendances']) && count($response['event']['attendances']) > 0) {
    echo "First Attendance Data Structure:\n";
    echo json_encode($response['event']['attendances'][0], JSON_PRETTY_PRINT);
} else {
    echo "No attendances in response!\n";
}

echo "\n\nFull Response (truncated):\n";
$shortResponse = $response;
if (isset($shortResponse['event']['attendances'])) {
    $shortResponse['event']['attendances'] = array_slice($shortResponse['event']['attendances'], 0, 2);
}
echo json_encode($shortResponse, JSON_PRETTY_PRINT);
