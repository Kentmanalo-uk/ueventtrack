<?php

namespace App\Console\Commands;

use App\Models\Attendance;
use App\Models\Fine;
use Carbon\Carbon;
use Illuminate\Console\Command;

class GenerateLateFines extends Command
{
    protected $signature = 'fines:generate-late';
    protected $description = 'Generate fines for all late attendances';

    public function handle()
    {
        $this->info('Generating fines for late attendances...');

        $lateAttendances = Attendance::where('status', 'late')
            ->with(['student', 'event'])
            ->get();

        $this->info("Found {$lateAttendances->count()} late attendances");

        $created = 0;
        $skipped = 0;

        foreach ($lateAttendances as $attendance) {
            // Check if fine already exists
            $exists = Fine::where('student_id', $attendance->student_id)
                ->where('event_id', $attendance->event_id)
                ->where('violation_type', 'late')
                ->exists();

            if ($exists) {
                $skipped++;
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

            // Create fine
            Fine::create([
                'student_id' => $attendance->student_id,
                'event_id' => $attendance->event_id,
                'academic_year_id' => $attendance->event->academic_year_id,
                'semester' => $semester,
                'period' => $attendance->event->event_type ?? 'whole_day',
                'violation_type' => 'late',
                'amount' => 25.00,
                'payment_status' => 'unpaid',
            ]);

            $this->line("✓ Created fine: {$attendance->student->first_name} {$attendance->student->last_name}");
            $created++;
        }

        $this->info("\n✓ Created: {$created} fines");
        $this->info("⊘ Skipped: {$skipped} fines (already exist)");
        $this->info('Done!');

        return 0;
    }
}
