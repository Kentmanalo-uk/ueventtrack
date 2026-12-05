<?php

namespace App\Console\Commands;

use App\Models\Attendance;
use App\Models\Fine;
use Carbon\Carbon;
use Illuminate\Console\Command;

class SyncLateFines extends Command
{
    protected $signature = 'fines:sync-late {--dry-run : Show what would be created without actually creating}';
    protected $description = 'Sync fines for all late attendances (create missing ones)';

    public function handle()
    {
        $dryRun = $this->option('dry-run');
        
        if ($dryRun) {
            $this->warn('DRY RUN MODE - No fines will be created');
        }
        
        $this->info('Syncing fines for late attendances...');

        // Get all late attendances
        $lateAttendances = Attendance::where('status', 'late')
            ->with(['student', 'event'])
            ->get();

        $this->info("Found {$lateAttendances->count()} late attendances");

        $created = 0;
        $skipped = 0;
        $errors = 0;

        foreach ($lateAttendances as $attendance) {
            // Check if fine already exists
            $exists = Fine::where('student_id', $attendance->student_id)
                ->where('event_id', $attendance->event_id)
                ->where('violation_type', 'late')
                ->exists();

            if ($exists) {
                $skipped++;
                $this->line("⊘ Fine already exists: {$attendance->student->first_name} {$attendance->student->last_name} @ {$attendance->event->event_name}");
                continue;
            }

            // Determine semester
            $eventDate = Carbon::parse($attendance->event->event_date);
            $month = $eventDate->month;
            
            if ($month >= 8 && $month <= 12) {
                $semester = '1st';
            } elseif ($month >= 1 && $month <= 5) {
                $semester = '2nd';
            } else {
                $semester = 'summer';
            }

            if ($dryRun) {
                $this->line("→ Would create fine: {$attendance->student->first_name} {$attendance->student->last_name} @ {$attendance->event->event_name} - ₱50.00");
                $created++;
            } else {
                try {
                    Fine::create([
                        'student_id' => $attendance->student_id,
                        'event_id' => $attendance->event_id,
                        'academic_year_id' => $attendance->event->academic_year_id,
                        'semester' => $semester,
                        'period' => 'morning_in', // Default, adjust as needed
                        'violation_type' => 'late',
                        'amount' => 50.00,
                        'payment_status' => 'unpaid',
                        'description' => "Late attendance fine for {$attendance->event->event_name}",
                    ]);

                    $this->line("✓ Created fine: {$attendance->student->first_name} {$attendance->student->last_name} @ {$attendance->event->event_name}");
                    $created++;
                } catch (\Exception $e) {
                    $this->error("✗ Error creating fine: {$e->getMessage()}");
                    $errors++;
                }
            }
        }

        $this->newLine();
        $this->info('=== Summary ===');
        $this->info("Created: {$created} fines");
        $this->info("Skipped: {$skipped} fines (already exist)");
        
        if ($errors > 0) {
            $this->error("Errors: {$errors}");
        }
        
        if ($dryRun) {
            $this->warn('This was a DRY RUN. Run without --dry-run to actually create fines.');
        } else {
            $this->newLine();
            $this->info('Final Stats:');
            $this->info('Total fines: ' . Fine::count());
            $this->info('Unpaid fines: ' . Fine::where('payment_status', 'unpaid')->count());
            $this->info('Total amount unpaid: ₱' . Fine::where('payment_status', 'unpaid')->sum('amount'));
        }

        return 0;
    }
}
