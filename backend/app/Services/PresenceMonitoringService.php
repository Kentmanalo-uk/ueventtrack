<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Event;
use App\Models\PresenceCheck;
use Carbon\Carbon;

class PresenceMonitoringService
{
    /**
     * Check interval in minutes
     * How often the mobile app automatically sends location updates
     */
    const CHECK_INTERVAL_MINUTES = 10;
    
    /**
     * Warning threshold - student appears to have left venue
     */
    const WARNING_THRESHOLD_MINUTES = 15;
    
    /**
     * Absence threshold - student confirmed left venue
     */
    const ABSENCE_THRESHOLD_MINUTES = 20;
    
    /**
     * Minimum attendance percentage required (can be configured per event)
     */
    const MINIMUM_ATTENDANCE_PERCENTAGE = 75.0;
    
    /**
     * Venue radius in meters - how far student can be from venue
     */
    const VENUE_RADIUS_METERS = 100;
    
    /**
     * Record automatic location update from mobile app
     * This is called automatically by the mobile app every 10 minutes
     */
    public static function recordAutomaticLocationUpdate(
        Attendance $attendance,
        float $latitude,
        float $longitude
    ): array {
        $event = $attendance->event;
        
        // Check if student is within venue geofence
        $isWithinVenue = false;
        $distance = null;
        
        if ($event->venue_lat && $event->venue_lng) {
            $distance = self::calculateDistance(
                $latitude,
                $longitude,
                $event->venue_lat,
                $event->venue_lng
            );
            
            $venueRadius = $event->venue_radius ?? self::VENUE_RADIUS_METERS;
            $isWithinVenue = $distance <= $venueRadius;
        }
        
        // Determine status based on location
        $status = $isWithinVenue ? 'present' : 'warning';
        
        // Record the check
        $check = $attendance->recordPresenceCheck('auto', $status, [
            'lat' => $latitude,
            'lng' => $longitude,
            'verified' => $isWithinVenue,
        ]);
        
        // Update attendance metrics
        $attendance->calculateAttendanceMetrics();
        
        return [
            'status' => $status,
            'is_within_venue' => $isWithinVenue,
            'distance_from_venue' => $distance,
            'venue_radius' => $event->venue_radius ?? self::VENUE_RADIUS_METERS,
            'message' => $isWithinVenue 
                ? 'You are at the event venue' 
                : 'Warning: You appear to be outside the event venue',
        ];
    }
    
    /**
     * Calculate distance between two coordinates (Haversine formula)
     */
    private static function calculateDistance($lat1, $lon1, $lat2, $lon2): float
    {
        $earthRadius = 6371000; // meters
        
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        
        $a = sin($dLat / 2) * sin($dLat / 2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($dLon / 2) * sin($dLon / 2);
        
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        
        return $earthRadius * $c;
    }
    
    /**
     * Check all attendances for an ongoing event
     * Identify students who haven't been seen recently
     */
    public static function monitorEventAttendances(Event $event): array
    {
        if ($event->status !== 'ongoing') {
            return ['message' => 'Event is not ongoing'];
        }
        
        $attendances = Attendance::where('event_id', $event->id)
            ->whereNull('check_out_time')
            ->with(['student', 'presenceChecks'])
            ->get();
        
        $results = [
            'total_checked_in' => $attendances->count(),
            'present' => 0,
            'warnings' => 0,
            'presumed_absent' => 0,
            'students_needing_check' => [],
            'students_with_warnings' => [],
            'students_absent' => [],
        ];
        
        foreach ($attendances as $attendance) {
            $minutesSinceLastSeen = $attendance->last_seen_at 
                ? now()->diffInMinutes($attendance->last_seen_at)
                : now()->diffInMinutes($attendance->check_in_time);
            
            if ($minutesSinceLastSeen >= self::ABSENCE_THRESHOLD_MINUTES) {
                // Student is presumed absent
                $results['presumed_absent']++;
                $results['students_absent'][] = [
                    'student_id' => $attendance->student_id,
                    'student_name' => $attendance->student->first_name . ' ' . $attendance->student->last_name,
                    'minutes_absent' => $minutesSinceLastSeen,
                    'last_seen' => $attendance->last_seen_at?->format('h:i A'),
                ];
                
                // Record absence check
                $attendance->recordPresenceCheck('auto', 'absent');
                
            } elseif ($minutesSinceLastSeen >= self::WARNING_THRESHOLD_MINUTES) {
                // Student needs to check in soon
                $results['warnings']++;
                $results['students_with_warnings'][] = [
                    'student_id' => $attendance->student_id,
                    'student_name' => $attendance->student->first_name . ' ' . $attendance->student->last_name,
                    'minutes_since_seen' => $minutesSinceLastSeen,
                    'last_seen' => $attendance->last_seen_at?->format('h:i A'),
                ];
                
                // Record warning
                $attendance->recordPresenceCheck('auto', 'warning');
                
            } elseif ($minutesSinceLastSeen >= self::CHECK_INTERVAL_MINUTES) {
                // Student should do next presence check
                $results['students_needing_check'][] = [
                    'student_id' => $attendance->student_id,
                    'student_name' => $attendance->student->first_name . ' ' . $attendance->student->last_name,
                    'minutes_since_seen' => $minutesSinceLastSeen,
                ];
                
            } else {
                // Student is present and recently checked
                $results['present']++;
            }
        }
        
        return $results;
    }
    
    /**
     * Get students who need to verify presence now
     */
    public static function getStudentsNeedingCheck(Event $event): array
    {
        $attendances = Attendance::where('event_id', $event->id)
            ->whereNull('check_out_time')
            ->with('student')
            ->get();
        
        $needingCheck = [];
        
        foreach ($attendances as $attendance) {
            $minutesSinceLastSeen = $attendance->last_seen_at 
                ? now()->diffInMinutes($attendance->last_seen_at)
                : now()->diffInMinutes($attendance->check_in_time);
            
            if ($minutesSinceLastSeen >= self::CHECK_INTERVAL_MINUTES) {
                $needingCheck[] = [
                    'student_id' => $attendance->student_id,
                    'student' => $attendance->student,
                    'minutes_since_seen' => $minutesSinceLastSeen,
                    'last_seen_at' => $attendance->last_seen_at,
                    'presence_checks' => $attendance->presence_checks,
                    'warnings' => $attendance->absence_warnings,
                    'status' => $minutesSinceLastSeen >= self::ABSENCE_THRESHOLD_MINUTES 
                        ? 'absent' 
                        : ($minutesSinceLastSeen >= self::WARNING_THRESHOLD_MINUTES ? 'warning' : 'check_needed'),
                ];
            }
        }
        
        return $needingCheck;
    }
    
    /**
     * Calculate final attendance metrics when event ends
     */
    public static function finalizeEventAttendances(Event $event): void
    {
        $attendances = Attendance::where('event_id', $event->id)->get();
        
        foreach ($attendances as $attendance) {
            // If no check-out time, use last_seen_at or mark as left early
            if (!$attendance->check_out_time) {
                if ($attendance->last_seen_at) {
                    $attendance->update(['check_out_time' => $attendance->last_seen_at]);
                    
                    // Check if they left significantly before event ended
                    $eventEnd = Carbon::parse($event->event_date->format('Y-m-d') . ' ' . $event->end_time);
                    if ($attendance->last_seen_at->lt($eventEnd->subMinutes(15))) {
                        $attendance->markLeftEarly();
                    }
                } else {
                    // No last_seen_at means they checked in but were never seen again
                    $attendance->markLeftEarly();
                }
            }
            
            // Calculate final metrics
            $attendance->calculateAttendanceMetrics();
        }
    }
    
    /**
     * Get real-time event monitoring dashboard data
     */
    public static function getEventMonitoringDashboard(Event $event): array
    {
        $attendances = Attendance::where('event_id', $event->id)
            ->with(['student', 'presenceChecks'])
            ->get();
        
        $totalCheckedIn = $attendances->count();
        $presentNow = 0;
        $warnings = 0;
        $absent = 0;
        
        $recentChecks = PresenceCheck::forEvent($event->id)
            ->recent(self::CHECK_INTERVAL_MINUTES)
            ->with('student')
            ->latest('checked_at')
            ->get();
        
        foreach ($attendances as $attendance) {
            $minutesSinceLastSeen = $attendance->last_seen_at 
                ? now()->diffInMinutes($attendance->last_seen_at)
                : now()->diffInMinutes($attendance->check_in_time);
            
            if ($minutesSinceLastSeen >= self::ABSENCE_THRESHOLD_MINUTES) {
                $absent++;
            } elseif ($minutesSinceLastSeen >= self::WARNING_THRESHOLD_MINUTES) {
                $warnings++;
            } else {
                $presentNow++;
            }
        }
        
        return [
            'event' => $event,
            'summary' => [
                'total_checked_in' => $totalCheckedIn,
                'present_now' => $presentNow,
                'warnings' => $warnings,
                'absent' => $absent,
                'attendance_rate' => $totalCheckedIn > 0 ? round(($presentNow / $totalCheckedIn) * 100, 2) : 0,
            ],
            'recent_checks' => $recentChecks,
            'check_interval_minutes' => self::CHECK_INTERVAL_MINUTES,
            'warning_threshold_minutes' => self::WARNING_THRESHOLD_MINUTES,
            'absence_threshold_minutes' => self::ABSENCE_THRESHOLD_MINUTES,
        ];
    }
    
    /**
     * Check if student needs to verify presence
     */
    public static function studentNeedsPresenceCheck(Attendance $attendance): bool
    {
        $minutesSinceLastSeen = $attendance->last_seen_at 
            ? now()->diffInMinutes($attendance->last_seen_at)
            : now()->diffInMinutes($attendance->check_in_time);
        
        return $minutesSinceLastSeen >= self::CHECK_INTERVAL_MINUTES;
    }
    
    /**
     * Get student's presence status
     */
    public static function getStudentPresenceStatus(Attendance $attendance): array
    {
        $minutesSinceLastSeen = $attendance->last_seen_at 
            ? now()->diffInMinutes($attendance->last_seen_at)
            : now()->diffInMinutes($attendance->check_in_time);
        
        $status = 'present';
        $message = 'You are marked as present';
        
        if ($minutesSinceLastSeen >= self::ABSENCE_THRESHOLD_MINUTES) {
            $status = 'absent';
            $message = 'You have been marked absent. Please check in immediately!';
        } elseif ($minutesSinceLastSeen >= self::WARNING_THRESHOLD_MINUTES) {
            $status = 'warning';
            $message = 'Please verify your presence soon to avoid being marked absent';
        } elseif ($minutesSinceLastSeen >= self::CHECK_INTERVAL_MINUTES) {
            $status = 'check_needed';
            $message = 'Time to verify your presence';
        }
        
        return [
            'status' => $status,
            'message' => $message,
            'minutes_since_last_seen' => $minutesSinceLastSeen,
            'last_seen_at' => $attendance->last_seen_at,
            'presence_checks_count' => $attendance->presence_checks,
            'warnings_count' => $attendance->absence_warnings,
            'next_check_in' => $attendance->last_seen_at 
                ? $attendance->last_seen_at->addMinutes(self::CHECK_INTERVAL_MINUTES)
                : $attendance->check_in_time->addMinutes(self::CHECK_INTERVAL_MINUTES),
        ];
    }
}
