<?php
// Temporary cache clearing script
// DELETE THIS FILE after use for security!

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);

echo "<h2>Clearing Caches...</h2>";

// Clear config cache
$kernel->call('config:clear');
echo "✓ Config cache cleared<br>";

// Clear application cache
$kernel->call('cache:clear');
echo "✓ Application cache cleared<br>";

// Clear route cache
$kernel->call('route:clear');
echo "✓ Route cache cleared<br>";

// Clear view cache
$kernel->call('view:clear');
echo "✓ View cache cleared<br>";

// Run migrations
$kernel->call('migrate', ['--force' => true]);
echo "✓ Migrations ran<br>";

// Clear OPcache
if (function_exists('opcache_reset')) {
    opcache_reset();
    echo "✓ OPcache cleared<br>";
}

echo "<h3 style='color: green;'>✅ All caches cleared! Delete this file now.</h3>";
echo "<p>File location: backend/public/clear-cache.php</p>";
