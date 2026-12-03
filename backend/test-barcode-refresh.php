<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Event;
use App\Services\EventDynamicBarcodeService;

echo "=== Testing Barcode Refresh ===\n\n";

$event = Event::find(37);

if (!$event) {
    echo "Event not found!\n";
    exit(1);
}

echo "Event: {$event->event_name}\n";
echo "Initial scan count: {$event->barcode_scan_count}\n";
echo "Initial token: " . substr($event->dynamic_barcode_token ?? 'null', 0, 30) . "...\n\n";

// Generate a barcode
$token1 = EventDynamicBarcodeService::generateEventBarcode($event, 15);
$event = $event->fresh();
echo "Generated token 1: " . substr($token1, 0, 30) . "...\n";
echo "Scan count after gen: {$event->barcode_scan_count}\n\n";

// Simulate a scan by validating the barcode
echo "Simulating scan...\n";
$result = EventDynamicBarcodeService::validateEventBarcode($token1);

if ($result && $result['valid']) {
    echo "✓ Validation successful\n";
    echo "Barcode refreshed: " . ($result['barcode_refreshed'] ? 'YES' : 'NO') . "\n\n";
    
    // Get fresh event data
    $event = Event::find(37);
    echo "New scan count: {$event->barcode_scan_count}\n";
    echo "New token: " . substr($event->dynamic_barcode_token, 0, 30) . "...\n";
    echo "Tokens different: " . ($token1 !== $event->dynamic_barcode_token ? 'YES ✓' : 'NO ✗') . "\n";
} else {
    echo "✗ Validation failed\n";
    print_r($result);
}

echo "\n=== Test Complete ===\n";
