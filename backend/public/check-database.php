<?php
// Database check and fix script
// DELETE THIS FILE after use for security!

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);

echo "<h2>Database Check</h2>";

try {
    // Check if events table has required columns
    $columns = DB::select("SHOW COLUMNS FROM events LIKE 'dynamic_barcode%'");
    
    echo "<h3>Events Table - Barcode Columns:</h3><ul>";
    foreach ($columns as $column) {
        echo "<li>" . $column->Field . " (" . $column->Type . ")</li>";
    }
    echo "</ul>";
    
    // Check for barcode_signature column
    $signatureColumn = DB::select("SHOW COLUMNS FROM events LIKE 'barcode_signature'");
    
    if (empty($signatureColumn)) {
        echo "<h3 style='color: orange;'>⚠️ Missing Column: barcode_signature</h3>";
        echo "<p>Running migration to add it...</p>";
        
        // Add the column
        DB::statement("ALTER TABLE events ADD COLUMN barcode_signature VARCHAR(16) NULL AFTER dynamic_barcode_token");
        echo "<p style='color: green;'>✓ Column added successfully!</p>";
    } else {
        echo "<p style='color: green;'>✓ barcode_signature column exists</p>";
    }
    
    // Check migration status
    echo "<h3>Running Migrations...</h3>";
    $kernel->call('migrate', ['--force' => true]);
    echo "<p style='color: green;'>✓ Migrations completed</p>";
    
    // Test barcode generation
    echo "<h3>Testing Barcode Generation...</h3>";
    $event = DB::table('events')->where('id', 9)->first();
    
    if ($event) {
        echo "<p>Event ID 9: " . $event->event_name . "</p>";
        echo "<p>Current token: " . ($event->dynamic_barcode_token ?? 'NULL') . "</p>";
        
        // Try to generate a new token
        $event = App\Models\Event::find(9);
        $token = App\Services\EventDynamicBarcodeService::generateEventBarcode($event, 15);
        
        echo "<p style='color: green;'>✓ New token generated: " . $token . "</p>";
    } else {
        echo "<p style='color: red;'>✗ Event ID 9 not found</p>";
    }
    
    echo "<h3 style='color: green;'>✅ All checks passed!</h3>";
    echo "<p><strong>DELETE THIS FILE NOW:</strong> backend/public/check-database.php</p>";
    
} catch (Exception $e) {
    echo "<h3 style='color: red;'>❌ Error:</h3>";
    echo "<pre>" . $e->getMessage() . "</pre>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
}
