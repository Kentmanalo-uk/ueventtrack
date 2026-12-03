<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$token = '393163713316';
echo "Checking token: {$token}\n";

$event = DB::table('events')->where('dynamic_barcode_token', $token)->first();

if ($event) {
    echo "✓ Found: Event ID {$event->id} ({$event->event_name})\n";
    echo "  Expires: {$event->dynamic_barcode_expires_at}\n";
    echo "  Scans: {$event->barcode_scan_count}\n";
} else {
    echo "✗ Token NOT FOUND in database\n";
    echo "\nAll current tokens:\n";
    $events = DB::table('events')->whereNotNull('dynamic_barcode_token')->get(['id', 'event_name', 'dynamic_barcode_token']);
    foreach ($events as $e) {
        echo "  Event {$e->id}: {$e->dynamic_barcode_token}\n";
    }
}
