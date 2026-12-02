<?php

namespace App\Console\Commands;

use App\Models\Event;
use App\Services\PresenceMonitoringService;
use Illuminate\Console\Command;

class MonitorEventPresence extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'presence:monitor {--event_id= : Specific event ID to monitor}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Monitor student presence during ongoing events';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('🔍 Monitoring event presence...');
        
        // Get ongoing events
        $query = Event::where('status', 'ongoing');
        
        if ($this->option('event_id')) {
            $query->where('id', $this->option('event_id'));
        }
        
        $events = $query->get();
        
        if ($events->isEmpty()) {
            $this->warn('No ongoing events to monitor.');
            return 0;
        }
        
        foreach ($events as $event) {
            $this->info("\n📍 Monitoring: {$event->event_name}");
            
            $results = PresenceMonitoringService::monitorEventAttendances($event);
            
            $this->line("   ✓ Present: {$results['present']}");
            $this->line("   ⚠ Warnings: {$results['warnings']}");
            $this->line("   ✗ Presumed Absent: {$results['presumed_absent']}");
            
            if (!empty($results['students_with_warnings'])) {
                $this->warn("\n   Students with warnings:");
                foreach ($results['students_with_warnings'] as $student) {
                    $this->line("   - {$student['student_name']} (not seen for {$student['minutes_since_seen']} min)");
                }
            }
            
            if (!empty($results['students_absent'])) {
                $this->error("\n   Students marked absent:");
                foreach ($results['students_absent'] as $student) {
                    $this->line("   - {$student['student_name']} (not seen for {$student['minutes_absent']} min)");
                }
            }
        }
        
        $this->info("\n✓ Monitoring completed!");
        
        return 0;
    }
}
