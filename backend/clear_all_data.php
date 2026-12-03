<?php

/**
 * Clear All Mock Data Script
 * 
 * This script will DELETE ALL:
 * - Students
 * - Events
 * - Attendance records
 * - Fines
 * - Academic years
 * 
 * Admin users are preserved.
 * 
 * Usage: php clear_all_data.php
 */

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;

echo "╔══════════════════════════════════════════════════════════════╗\n";
echo "║            CLEAR ALL MOCK DATA - DESTRUCTIVE                 ║\n";
echo "╚══════════════════════════════════════════════════════════════╝\n\n";

echo "⚠️  WARNING: This will permanently delete:\n";
echo "   • All students\n";
echo "   • All events\n";
echo "   • All attendance records\n";
echo "   • All fines\n";
echo "   • All academic years\n\n";

echo "Admin users will be preserved.\n\n";

// Count current records
$counts = [
    'Students' => \App\Models\Student::count(),
    'Events' => \App\Models\Event::count(),
    'Attendances' => \App\Models\Attendance::count(),
    'Fines' => \App\Models\Fine::count(),
    'Academic Years' => \App\Models\AcademicYear::count(),
];

echo "Current database:\n";
foreach ($counts as $table => $count) {
    echo "   • {$table}: {$count} records\n";
}
echo "\n";

// Ask for confirmation
echo "Type 'DELETE' to confirm: ";
$handle = fopen("php://stdin", "r");
$input = trim(fgets($handle));
fclose($handle);

if ($input !== 'DELETE') {
    echo "\n❌ Cancelled. No data was deleted.\n";
    exit(0);
}

echo "\n🗑️  Deleting all data...\n\n";

try {
    DB::beginTransaction();

    // Delete in correct order (respecting foreign keys)
    $deleted = [];
    
    echo "Deleting fines... ";
    $deleted['Fines'] = \App\Models\Fine::query()->delete();
    echo "✓ ({$deleted['Fines']} deleted)\n";
    
    echo "Deleting attendances... ";
    $deleted['Attendances'] = \App\Models\Attendance::query()->delete();
    echo "✓ ({$deleted['Attendances']} deleted)\n";
    
    echo "Deleting events... ";
    $deleted['Events'] = \App\Models\Event::query()->delete();
    echo "✓ ({$deleted['Events']} deleted)\n";
    
    echo "Deleting students... ";
    $deleted['Students'] = \App\Models\Student::query()->delete();
    echo "✓ ({$deleted['Students']} deleted)\n";
    
    echo "Deleting academic years... ";
    $deleted['Academic Years'] = \App\Models\AcademicYear::query()->delete();
    echo "✓ ({$deleted['Academic Years']} deleted)\n";

    DB::commit();

    echo "\n";
    echo "╔══════════════════════════════════════════════════════════════╗\n";
    echo "║                    DELETION COMPLETE                          ║\n";
    echo "╚══════════════════════════════════════════════════════════════╝\n\n";

    echo "📊 Summary:\n";
    echo str_repeat("─", 40) . "\n";
    foreach ($deleted as $table => $count) {
        echo sprintf("%-20s : %d deleted\n", $table, $count);
    }
    echo str_repeat("─", 40) . "\n\n";

    echo "✅ Database is now empty and ready for real data!\n";
    echo "✅ Admin users preserved: " . \App\Models\User::whereIn('role', ['admin', 'officer'])->count() . " user(s)\n\n";

} catch (\Exception $e) {
    DB::rollBack();
    echo "\n❌ Error: {$e->getMessage()}\n";
    exit(1);
}
