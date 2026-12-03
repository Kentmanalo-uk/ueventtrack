<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$timestamp = date('Y-m-d_His');
$filename = "../database_backup_{$timestamp}.sql";

echo "🗄️  Exporting database...\n\n";

$dbConfig = config('database.connections.mysql');
$dbName = $dbConfig['database'];
$dbHost = $dbConfig['host'];
$dbPort = $dbConfig['port'];
$dbUser = $dbConfig['username'];
$dbPass = $dbConfig['password'];

// Build mysqldump command
$command = sprintf(
    'mysqldump -h %s -P %s -u %s %s %s > %s',
    escapeshellarg($dbHost),
    escapeshellarg($dbPort),
    escapeshellarg($dbUser),
    $dbPass ? '-p' . escapeshellarg($dbPass) : '',
    escapeshellarg($dbName),
    escapeshellarg($filename)
);

// Try to find mysqldump in common locations
$mysqldumpPaths = [
    'mysqldump', // In PATH
    'C:/xampp/mysql/bin/mysqldump.exe',
    'C:/laragon/bin/mysql/mysql-8.0.30-winx64/bin/mysqldump.exe',
    'C:/wamp64/bin/mysql/mysql8.0.31/bin/mysqldump.exe',
    'C:/Program Files/MySQL/MySQL Server 8.0/bin/mysqldump.exe',
];

$mysqldumpPath = null;
foreach ($mysqldumpPaths as $path) {
    if (file_exists($path) || shell_exec("where $path 2>nul")) {
        $mysqldumpPath = $path;
        break;
    }
}

if (!$mysqldumpPath) {
    echo "❌ mysqldump not found!\n";
    echo "📋 Manual export instructions:\n\n";
    echo "1. Open phpMyAdmin or MySQL Workbench\n";
    echo "2. Select database: {$dbName}\n";
    echo "3. Export as SQL file\n";
    echo "4. Save as: database_backup_{$timestamp}.sql\n\n";
    echo "OR use Laravel backup command:\n";
    echo "   php artisan db:seed --class=DatabaseBackupSeeder\n\n";
    exit(1);
}

echo "📂 Database: {$dbName}\n";
echo "📁 Output file: {$filename}\n\n";

$command = str_replace('mysqldump', $mysqldumpPath, $command);
exec($command, $output, $returnCode);

if ($returnCode === 0 && file_exists($filename)) {
    $size = filesize($filename);
    $sizeKB = round($size / 1024, 2);
    echo "✅ Database exported successfully!\n";
    echo "📊 File size: {$sizeKB} KB\n";
    echo "📂 Location: {$filename}\n\n";
    
    echo "📤 Next steps to upload to ueventtrack.online:\n\n";
    echo "1. Connect to your server via SSH or cPanel\n";
    echo "2. Upload this file: {$filename}\n";
    echo "3. Import using one of these methods:\n\n";
    echo "   Method 1 - phpMyAdmin:\n";
    echo "   - Login to phpMyAdmin on ueventtrack.online\n";
    echo "   - Select your database\n";
    echo "   - Click 'Import' tab\n";
    echo "   - Choose the .sql file\n";
    echo "   - Click 'Go'\n\n";
    echo "   Method 2 - SSH:\n";
    echo "   mysql -u username -p database_name < {$filename}\n\n";
    echo "   Method 3 - Laravel:\n";
    echo "   mysql -u username -p database_name < {$filename}\n\n";
} else {
    echo "❌ Export failed!\n";
    echo "Error code: {$returnCode}\n";
}
