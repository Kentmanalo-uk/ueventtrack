<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\Event;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class AttendanceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get the first event (or all events if you want to seed all)
        $events = Event::orderBy('id')->get();
        
        if ($events->count() === 0) {
            $this->command->error('❌ No events found. Please run EventSeeder first.');
            return;
        }

        // Get all students
        $students = Student::where('status', 'active')->get();
        
        if ($students->count() === 0) {
            $this->command->error('❌ No students found. Please run StudentSeeder first.');
            return;
        }

        $this->command->info('📋 Creating attendance records for ' . $events->count() . ' event(s)...');
        $this->command->info('');

        foreach ($events as $event) {
            $this->seedEventAttendance($event, $students);
        }
    }

    /**
     * Seed attendance for a specific event
     */
    private function seedEventAttendance($event, $students): void
    {
        $this->command->info("📋 Event: {$event->event_name}");

        // Calculate event start time
        $eventDateTime = Carbon::parse($event->event_date->format('Y-m-d') . ' ' . $event->start_time);
        
        // Filter students by program if event is program-specific
        $eligibleStudents = $students;
        if ($event->program && $event->program !== 'All Programs') {
            $eligibleStudents = $students->filter(function($student) use ($event) {
                return strtolower($student->course) === strtolower($event->program);
            });
            
            if ($eligibleStudents->count() === 0) {
                $this->command->warn("   ⚠️  No students found for program: {$event->program}");
                $this->command->info('');
                return;
            }
        }
        
        // 60% attendance rate for program-specific events, 40% for All Programs
        $attendanceRate = ($event->program === 'All Programs') ? 0.6 : 0.8;
        $attendeeCount = max(1, (int)($eligibleStudents->count() * $attendanceRate));
        
        // Select random students for attendance
        $attendingStudents = $eligibleStudents->random(min($attendeeCount, $eligibleStudents->count()));
        
        $presentCount = 0;
        $lateCount = 0;

        foreach ($attendingStudents as $index => $student) {
            // 70% will be present (on time), 30% will be late
            $isLate = ($index % 10) < 3; // Every 3 out of 10 students is late
            
            if ($isLate) {
                // Late arrival: 5-30 minutes after event start
                $checkInTime = $eventDateTime->copy()->addMinutes(rand(5, 30));
                $status = 'late';
                $lateCount++;
            } else {
                // On time: 1-30 minutes before event start
                $checkInTime = $eventDateTime->copy()->subMinutes(rand(1, 30));
                $status = 'present';
                $presentCount++;
            }

            // Random verification method
            $verificationMethods = ['barcode', 'facial', 'manual'];
            $verificationMethod = $verificationMethods[array_rand($verificationMethods)];

            // Add random GPS coordinates near venue (simulate being at venue)
            $latOffset = (rand(-50, 50) / 100000); // ~50 meters variation
            $lngOffset = (rand(-50, 50) / 100000);
            
            $locationLat = $event->venue_lat ? $event->venue_lat + $latOffset : null;
            $locationLng = $event->venue_lng ? $event->venue_lng + $lngOffset : null;

            Attendance::create([
                'student_id' => $student->id,
                'event_id' => $event->id,
                'check_in_time' => $checkInTime,
                'verification_method' => $verificationMethod,
                'location_lat' => $locationLat,
                'location_lng' => $locationLng,
                'location_verified' => true,
                'status' => $status,
            ]);
        }

        $absentCount = $eligibleStudents->count() - $attendingStudents->count();

        $this->command->info("   ✅ Total Eligible: {$eligibleStudents->count()}");
        $this->command->info("   ✅ Attended: {$attendingStudents->count()} (Present: {$presentCount}, Late: {$lateCount})");
        $this->command->info("   ✅ Absent: {$absentCount}");
        $this->command->info('');
    }
}
