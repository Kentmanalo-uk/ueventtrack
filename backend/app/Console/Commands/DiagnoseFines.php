<?php

namespace App\Console\Commands;

use App\Models\Attendance;
use App\Models\Fine;
use App\Models\Event;
use App\Models\Student;
use Illuminate\Console\Command;

class DiagnoseFines extends Command
{
    protected $signature = 'fines:diagnose';
    protected $description = 'Diagnose fines system and show detailed statistics';

    public function handle()
    {
        $this->info('=== FINES SYSTEM DIAGNOSTICS ===');
        $this->newLine();

        // 1. Database counts
        $this->info('1. DATABASE OVERVIEW');
        $this->table(
            ['Metric', 'Count'],
            [
                ['Total Students', Student::count()],
                ['Active Students', Student::where('status', 'active')->count()],
                ['Total Events', Event::count()],
                ['Completed Events', Event::where('status', 'completed')->count()],
                ['Total Attendances', Attendance::count()],
                ['Late Attendances', Attendance::where('status', 'late')->count()],
                ['Total Fines', Fine::count()],
            ]
        );
        $this->newLine();

        // 2. Fine breakdown
        $this->info('2. FINES BREAKDOWN');
        $this->table(
            ['Status', 'Count', 'Total Amount'],
            [
                [
                    'Unpaid',
                    Fine::where('payment_status', 'unpaid')->count(),
                    '₱' . number_format(Fine::where('payment_status', 'unpaid')->sum('amount'), 2)
                ],
                [
                    'Paid',
                    Fine::where('payment_status', 'paid')->count(),
                    '₱' . number_format(Fine::where('payment_status', 'paid')->sum('amount'), 2)
                ],
                [
                    'Waived',
                    Fine::where('payment_status', 'waived')->count(),
                    '₱' . number_format(Fine::where('payment_status', 'waived')->sum('amount'), 2)
                ],
            ]
        );
        $this->newLine();

        // 3. Violation types
        $this->info('3. BY VIOLATION TYPE');
        $this->table(
            ['Type', 'Count', 'Total Amount'],
            [
                [
                    'Late',
                    Fine::where('violation_type', 'late')->count(),
                    '₱' . number_format(Fine::where('violation_type', 'late')->sum('amount'), 2)
                ],
                [
                    'Absent',
                    Fine::where('violation_type', 'absent')->count(),
                    '₱' . number_format(Fine::where('violation_type', 'absent')->sum('amount'), 2)
                ],
                [
                    'Incomplete',
                    Fine::where('violation_type', 'incomplete')->count(),
                    '₱' . number_format(Fine::where('violation_type', 'incomplete')->sum('amount'), 2)
                ],
            ]
        );
        $this->newLine();

        // 4. Check for missing fines
        $this->info('4. LATE ATTENDANCES VS FINES');
        $lateAttendances = Attendance::where('status', 'late')->get();
        $lateWithFines = 0;
        $lateWithoutFines = [];

        foreach ($lateAttendances as $attendance) {
            $hasFine = Fine::where('student_id', $attendance->student_id)
                ->where('event_id', $attendance->event_id)
                ->where('violation_type', 'late')
                ->exists();
            
            if ($hasFine) {
                $lateWithFines++;
            } else {
                $lateWithoutFines[] = $attendance;
            }
        }

        $this->info("Late attendances with fines: {$lateWithFines}");
        $this->info("Late attendances WITHOUT fines: " . count($lateWithoutFines));
        
        if (count($lateWithoutFines) > 0) {
            $this->newLine();
            $this->warn('⚠ Found late attendances without fines!');
            $this->table(
                ['Student ID', 'Student Name', 'Event', 'Check-in Time'],
                collect($lateWithoutFines)->map(function ($att) {
                    return [
                        $att->student->student_id,
                        "{$att->student->first_name} {$att->student->last_name}",
                        $att->event->event_name,
                        $att->check_in_time
                    ];
                })->take(10)->toArray()
            );
            
            if (count($lateWithoutFines) > 10) {
                $this->info('... and ' . (count($lateWithoutFines) - 10) . ' more');
            }
            
            $this->newLine();
            $this->info('💡 Run "php artisan fines:sync-late" to create missing fines');
        } else {
            $this->info('✓ All late attendances have corresponding fines');
        }

        $this->newLine();

        // 5. Recent fines
        $this->info('5. RECENT FINES (Last 5)');
        $recentFines = Fine::with(['student', 'event'])
            ->latest()
            ->take(5)
            ->get();

        if ($recentFines->isEmpty()) {
            $this->warn('No fines found in the system');
        } else {
            $this->table(
                ['ID', 'Student', 'Event', 'Type', 'Amount', 'Status', 'Created'],
                $recentFines->map(function ($fine) {
                    return [
                        $fine->id,
                        "{$fine->student->first_name} {$fine->student->last_name}",
                        $fine->event->event_name,
                        $fine->violation_type,
                        '₱' . number_format($fine->amount, 2),
                        $fine->payment_status,
                        $fine->created_at->format('Y-m-d H:i')
                    ];
                })->toArray()
            );
        }

        $this->newLine();
        $this->info('=== DIAGNOSTICS COMPLETE ===');
        
        return 0;
    }
}
