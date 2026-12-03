<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;

echo "=== Current Event Barcodes ===\n\n";

$events = DB::table('events')
    ->select('id', 'event_name', 'dynamic_barcode_token', 'barcode_scan_count', 'dynamic_barcode_expires_at')
    ->whereNotNull('dynamic_barcode_token')
    ->get();

foreach ($events as $event) {
    echo "Event ID: {$event->id}\n";
    echo "Name: {$event->event_name}\n";
    echo "Token: {$event->dynamic_barcode_token}\n";
    echo "Scan Count: {$event->barcode_scan_count}\n";
    echo "Expires: {$event->dynamic_barcode_expires_at}\n";
    echo "---\n";
}

echo "\n=== Testing Scanned Token ===\n";
$scannedToken = '393154717449';
echo "Scanned: {$scannedToken}\n";

$foundEvent = DB::table('events')
    ->where('dynamic_barcode_token', $scannedToken)
    ->first();

if ($foundEvent) {
    echo "✓ Found event: {$foundEvent->event_name} (ID: {$foundEvent->id})\n";
} else {
    echo "✗ Token not found in database\n";
    echo "This means the web display has a different token than what was scanned.\n";
}
