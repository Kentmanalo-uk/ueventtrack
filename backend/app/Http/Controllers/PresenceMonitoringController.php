<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Event;
use App\Services\PresenceMonitoringService;
use Illuminate\Http\Request;

class PresenceMonitoringController extends Controller
{
    /**
     * Record student presence check
     * Students can scan barcode/use face recognition to verify they're still present
     */
    public function recordPresence(Request $request)
    {
        $request->validate([
            'attendance_id' => 'required|exists:attendances,id',
            'verification_method' => 'required|in:barcode,facial,manual',
            'location_lat' => 'nullable|numeric',
            'location_lng' => 'nullable|numeric',
        ]);

        $attendance = Attendance::findOrFail($request->attendance_id);
        
        // Verify event is still ongoing
        if ($attendance->event->status !== 'ongoing') {
            return response()->json([
                'message' => 'Event is not currently ongoing',
            ], 422);
        }

        $location = null;
        if ($request->location_lat && $request->location_lng) {
            $location = [
                'lat' => $request->location_lat,
                'lng' => $request->location_lng,
                'verified' => false, // Will be verified if needed
            ];
        }

        $check = PresenceMonitoringService::recordPresence(
            $attendance,
            $request->verification_method,
            $location
        );

        return response()->json([
            'message' => 'Presence verified successfully',
            'check' => $check,
            'attendance' => $attendance->fresh(),
            'status' => PresenceMonitoringService::getStudentPresenceStatus($attendance),
        ]);
    }

    /**
     * Get event monitoring dashboard
     * Shows real-time presence data for an ongoing event
     */
    public function getEventMonitoring(Event $event)
    {
        $dashboard = PresenceMonitoringService::getEventMonitoringDashboard($event);

        return response()->json($dashboard);
    }

    /**
     * Get students needing presence check
     */
    public function getStudentsNeedingCheck(Event $event)
    {
        $students = PresenceMonitoringService::getStudentsNeedingCheck($event);

        return response()->json([
            'event_id' => $event->id,
            'event_name' => $event->event_name,
            'students_needing_check' => $students,
            'count' => count($students),
        ]);
    }

    /**
     * Monitor event attendances (admin/officer action)
     * Manually trigger monitoring check
     */
    public function monitorEvent(Event $event)
    {
        $results = PresenceMonitoringService::monitorEventAttendances($event);

        return response()->json([
            'message' => 'Event monitoring completed',
            'results' => $results,
        ]);
    }

    /**
     * Get student's own presence status
     */
    public function getMyPresenceStatus(Request $request)
    {
        $user = $request->user();

        if ($user->role !== 'student' || !$user->student_record_id) {
            return response()->json(['message' => 'Not authorized'], 403);
        }

        // Get student's current ongoing event attendance
        $attendance = Attendance::where('student_id', $user->student_record_id)
            ->whereHas('event', function ($query) {
                $query->where('status', 'ongoing');
            })
            ->whereNull('check_out_time')
            ->with(['event', 'presenceChecks'])
            ->first();

        if (!$attendance) {
            return response()->json([
                'message' => 'No ongoing event attendance found',
                'has_active_attendance' => false,
            ]);
        }

        $status = PresenceMonitoringService::getStudentPresenceStatus($attendance);

        return response()->json([
            'has_active_attendance' => true,
            'attendance' => $attendance,
            'event' => $attendance->event,
            'status' => $status,
            'recent_checks' => $attendance->presenceChecks()
                ->latest('checked_at')
                ->limit(5)
                ->get(),
        ]);
    }

    /**
     * Student check-in for presence verification
     * Quick endpoint for students to verify they're still at the event
     */
    public function quickPresenceCheck(Request $request)
    {
        $request->validate([
            'event_id' => 'required|exists:events,id',
            'verification_method' => 'required|in:barcode,facial,manual',
            'location_lat' => 'nullable|numeric',
            'location_lng' => 'nullable|numeric',
        ]);

        $user = $request->user();

        if ($user->role !== 'student' || !$user->student_record_id) {
            return response()->json(['message' => 'Not authorized'], 403);
        }

        $attendance = Attendance::where('student_id', $user->student_record_id)
            ->where('event_id', $request->event_id)
            ->whereNull('check_out_time')
            ->first();

        if (!$attendance) {
            return response()->json([
                'message' => 'No active attendance found for this event',
            ], 404);
        }

        $location = null;
        if ($request->location_lat && $request->location_lng) {
            $location = [
                'lat' => $request->location_lat,
                'lng' => $request->location_lng,
                'verified' => false,
            ];
        }

        $check = $attendance->recordPresenceCheck(
            $request->verification_method,
            'present',
            $location
        );

        $status = PresenceMonitoringService::getStudentPresenceStatus($attendance);

        return response()->json([
            'message' => '✓ Presence verified! You are marked as present.',
            'check' => $check,
            'status' => $status,
            'next_check_time' => $status['next_check_in']->format('h:i A'),
        ]);
    }

    /**
     * Automatic location update from mobile app
     * Called every 10 minutes automatically in background
     */
    public function automaticLocationUpdate(Request $request)
    {
        $request->validate([
            'event_id' => 'required|exists:events,id',
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
        ]);

        $user = $request->user();

        if ($user->role !== 'student' || !$user->student_record_id) {
            return response()->json(['message' => 'Not authorized'], 403);
        }

        // Find active attendance for this event
        $attendance = Attendance::where('student_id', $user->student_record_id)
            ->where('event_id', $request->event_id)
            ->whereNull('check_out_time')
            ->first();

        if (!$attendance) {
            return response()->json([
                'message' => 'No active attendance found',
                'should_stop_tracking' => true,
            ], 404);
        }

        // Check if event is still ongoing
        if ($attendance->event->status !== 'ongoing') {
            return response()->json([
                'message' => 'Event is no longer ongoing',
                'should_stop_tracking' => true,
            ]);
        }

        // Record automatic location update
        $result = PresenceMonitoringService::recordAutomaticLocationUpdate(
            $attendance,
            $request->latitude,
            $request->longitude
        );

        return response()->json([
            'message' => 'Location updated',
            'should_stop_tracking' => false,
            'result' => $result,
            'attendance' => [
                'presence_checks' => $attendance->presence_checks,
                'last_seen_at' => $attendance->last_seen_at,
                'attendance_percentage' => $attendance->attendance_percentage,
            ],
        ]);
    }

    /**
     * Finalize event attendances when event ends
     */
    public function finalizeEvent(Event $event)
    {
        if ($event->status !== 'completed') {
            return response()->json([
                'message' => 'Event must be marked as completed first',
            ], 422);
        }

        PresenceMonitoringService::finalizeEventAttendances($event);

        return response()->json([
            'message' => 'Event attendances finalized successfully',
            'event_id' => $event->id,
        ]);
    }

    /**
     * Get presence check history for an attendance
     */
    public function getPresenceHistory(Attendance $attendance)
    {
        $checks = $attendance->presenceChecks()
            ->latest('checked_at')
            ->get();

        return response()->json([
            'attendance' => $attendance,
            'student' => $attendance->student,
            'event' => $attendance->event,
            'checks' => $checks,
            'summary' => [
                'total_checks' => $checks->count(),
                'present_checks' => $checks->where('status', 'present')->count(),
                'warning_checks' => $checks->where('status', 'warning')->count(),
                'absent_checks' => $checks->where('status', 'absent')->count(),
            ],
        ]);
    }
}
