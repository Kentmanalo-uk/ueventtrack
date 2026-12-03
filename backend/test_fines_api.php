<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "=== Testing Fines Statistics ===\n\n";

$stats = [
    'total_unpaid' => \App\Models\Fine::where('payment_status', 'unpaid')->where('violation_type', 'late')->sum('amount'),
    'total_paid' => \App\Models\Fine::where('payment_status', 'paid')->where('violation_type', 'late')->sum('amount'),
    'total_waived' => \App\Models\Fine::where('payment_status', 'waived')->where('violation_type', 'late')->sum('amount'),
    'count_unpaid' => \App\Models\Fine::where('payment_status', 'unpaid')->where('violation_type', 'late')->count(),
    'count_paid' => \App\Models\Fine::where('payment_status', 'paid')->where('violation_type', 'late')->count(),
    'count_waived' => \App\Models\Fine::where('payment_status', 'waived')->where('violation_type', 'late')->count(),
];

echo "Statistics Response:\n";
echo json_encode($stats, JSON_PRETTY_PRINT);
echo "\n\n";

echo "=== Testing Fines List ===\n\n";
$fines = \App\Models\Fine::with(['student', 'event'])->where('violation_type', 'late')->latest()->take(3)->get();
echo "Total Late Fines: " . \App\Models\Fine::where('violation_type', 'late')->count() . "\n";
echo "First 3 fines:\n";
foreach ($fines as $fine) {
    echo "  - {$fine->student->first_name} {$fine->student->last_name}: ₱{$fine->amount} ({$fine->payment_status})\n";
}
