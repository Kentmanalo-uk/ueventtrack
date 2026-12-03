<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Student;
use App\Models\Attendance;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Carbon\Carbon;

class AttendanceReportController extends Controller
{
    /**
     * Get attendance report for an event with status classification
     */
    public function getEventAttendanceReport(Request $request, int $eventId): JsonResponse
    {
        $event = Event::findOrFail($eventId);
        
        $allStudents = Student::active()
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get();

        $attendances = Attendance::where('event_id', $eventId)
            ->with('student')
            ->get()
            ->keyBy('student_id');

        $report = $allStudents->map(function ($student) use ($attendances, $event) {
            $attendance = $attendances->get($student->id);
            
            if ($attendance) {
                $status = $this->determineStatus($attendance, $event);
                
                return [
                    'student_id' => $student->student_id,
                    'first_name' => $student->first_name,
                    'last_name' => $student->last_name,
                    'course' => $student->course,
                    'year_level' => $student->year_level,
                    'status' => $status,
                    'check_in_time' => $attendance->check_in_time ? $attendance->check_in_time->format('Y-m-d H:i:s') : null,
                    'check_out_time' => $attendance->check_out_time ? $attendance->check_out_time->format('Y-m-d H:i:s') : null,
                    'verification_method' => $attendance->verification_method,
                    'location_verified' => $attendance->location_verified,
                    'attendance_percentage' => $attendance->attendance_percentage,
                    'left_early' => $attendance->left_early,
                ];
            }

            return [
                'student_id' => $student->student_id,
                'first_name' => $student->first_name,
                'last_name' => $student->last_name,
                'course' => $student->course,
                'year_level' => $student->year_level,
                'status' => 'absent',
                'check_in_time' => null,
                'check_out_time' => null,
                'verification_method' => null,
                'location_verified' => false,
                'attendance_percentage' => 0,
                'left_early' => false,
            ];
        });

        // Calculate summary statistics
        $summary = [
            'total_students' => $allStudents->count(),
            'present' => $report->where('status', 'present')->count(),
            'late' => $report->where('status', 'late')->count(),
            'absent' => $report->where('status', 'absent')->count(),
            'attendance_rate' => $allStudents->count() > 0 
                ? round((($report->where('status', 'present')->count() + $report->where('status', 'late')->count()) / $allStudents->count()) * 100, 2)
                : 0,
        ];

        return response()->json([
            'event' => [
                'id' => $event->id,
                'name' => $event->event_name,
                'date' => $event->event_date->format('Y-m-d'),
                'start_time' => $event->start_time,
                'end_time' => $event->end_time,
                'check_in_start' => $event->check_in_start,
                'check_in_end' => $event->check_in_end,
                'venue' => $event->venue,
            ],
            'summary' => $summary,
            'attendances' => $report->values(),
        ]);
    }

    /**
     * Get overall attendance report (all events)
     */
    public function getOverallAttendanceReport(Request $request): JsonResponse
    {
        $period = $request->query('period', 'all'); // all, weekly, monthly, yearly
        
        $query = Event::query();
        
        // Apply period filter
        switch ($period) {
            case 'weekly':
                $query->whereBetween('event_date', [
                    Carbon::now()->startOfWeek(),
                    Carbon::now()->endOfWeek()
                ]);
                break;
            case 'monthly':
                $query->whereMonth('event_date', Carbon::now()->month)
                      ->whereYear('event_date', Carbon::now()->year);
                break;
            case 'yearly':
                $query->whereYear('event_date', Carbon::now()->year);
                break;
        }

        $events = $query->with('attendances')->orderByDesc('event_date')->get();
        
        $allStudents = Student::active()->get();
        $totalStudents = $allStudents->count();

        $eventReports = $events->map(function ($event) use ($totalStudents) {
            $attendances = $event->attendances;
            $uniqueAttendees = $attendances->unique('student_id');
            
            $presentCount = $attendances->where('status', 'present')->unique('student_id')->count();
            $lateCount = $attendances->where('status', 'late')->unique('student_id')->count();
            $absentCount = $totalStudents - $uniqueAttendees->count();

            return [
                'event_id' => $event->id,
                'event_name' => $event->event_name,
                'event_date' => $event->event_date->format('Y-m-d'),
                'start_time' => $event->start_time,
                'end_time' => $event->end_time,
                'venue' => $event->venue,
                'status' => $event->status,
                'academic_year_id' => $event->academic_year_id,
                'total_students' => $totalStudents,
                'present' => $presentCount,
                'late' => $lateCount,
                'absent' => $absentCount,
                'attendance_rate' => $totalStudents > 0 
                    ? round((($presentCount + $lateCount) / $totalStudents) * 100, 2)
                    : 0,
            ];
        });

        // Calculate overall summary
        $totalPresent = $eventReports->sum('present');
        $totalLate = $eventReports->sum('late');
        $totalAbsent = $eventReports->sum('absent');
        $totalPossibleAttendances = $totalStudents * $events->count();

        return response()->json([
            'period' => $period,
            'total_events' => $events->count(),
            'total_students' => $totalStudents,
            'summary' => [
                'present' => $totalPresent,
                'late' => $totalLate,
                'absent' => $totalAbsent,
                'attendance_rate' => $totalPossibleAttendances > 0
                    ? round((($totalPresent + $totalLate) / $totalPossibleAttendances) * 100, 2)
                    : 0,
            ],
            'events' => $eventReports->values(),
        ]);
    }

    /**
     * Get student attendance report (individual student across all events)
     */
    public function getStudentAttendanceReport(Request $request, int $studentId): JsonResponse
    {
        $student = Student::findOrFail($studentId);
        
        $events = Event::orderByDesc('event_date')->get();
        
        $attendances = Attendance::where('student_id', $studentId)
            ->with('event')
            ->get()
            ->keyBy('event_id');

        $report = $events->map(function ($event) use ($attendances, $student) {
            $attendance = $attendances->get($event->id);
            
            if ($attendance) {
                $status = $this->determineStatus($attendance, $event);
                
                return [
                    'event_id' => $event->id,
                    'event_name' => $event->event_name,
                    'event_date' => $event->event_date->format('Y-m-d'),
                    'start_time' => $event->start_time,
                    'end_time' => $event->end_time,
                    'venue' => $event->venue,
                    'status' => $status,
                    'check_in_time' => $attendance->check_in_time ? $attendance->check_in_time->format('Y-m-d H:i:s') : null,
                    'check_out_time' => $attendance->check_out_time ? $attendance->check_out_time->format('Y-m-d H:i:s') : null,
                    'verification_method' => $attendance->verification_method,
                    'attendance_percentage' => $attendance->attendance_percentage,
                    'left_early' => $attendance->left_early,
                ];
            }

            return [
                'event_id' => $event->id,
                'event_name' => $event->event_name,
                'event_date' => $event->event_date->format('Y-m-d'),
                'start_time' => $event->start_time,
                'end_time' => $event->end_time,
                'venue' => $event->venue,
                'status' => 'absent',
                'check_in_time' => null,
                'check_out_time' => null,
                'verification_method' => null,
                'attendance_percentage' => 0,
                'left_early' => false,
            ];
        });

        // Calculate summary
        $summary = [
            'total_events' => $events->count(),
            'present' => $report->where('status', 'present')->count(),
            'late' => $report->where('status', 'late')->count(),
            'absent' => $report->where('status', 'absent')->count(),
            'attendance_rate' => $events->count() > 0
                ? round((($report->where('status', 'present')->count() + $report->where('status', 'late')->count()) / $events->count()) * 100, 2)
                : 0,
        ];

        return response()->json([
            'student' => [
                'id' => $student->id,
                'student_id' => $student->student_id,
                'first_name' => $student->first_name,
                'last_name' => $student->last_name,
                'course' => $student->course,
                'year_level' => $student->year_level,
            ],
            'summary' => $summary,
            'events' => $report->values(),
        ]);
    }

    /**
     * Determine status (Present, Late, or Absent) based on check-in time
     */
    private function determineStatus(Attendance $attendance, Event $event): string
    {
        // If already marked with status, use it
        if ($attendance->status) {
            return $attendance->status;
        }

        // Otherwise determine based on check-in time
        if (!$attendance->check_in_time) {
            return 'absent';
        }

        $checkInTime = $attendance->check_in_time;
        $checkInEnd = Carbon::parse($event->event_date->format('Y-m-d') . ' ' . $event->check_in_end);

        if ($checkInTime->lte($checkInEnd)) {
            return 'present';
        }

        return 'late';
    }
}
