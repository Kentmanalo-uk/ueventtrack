<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Event;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class AttendanceController extends Controller
{
    public function processCheckin(Request $request): JsonResponse
    {
        try {
            // Simple logging
            \Log::info('Check-in attempt', [
                'event_id' => $request->event_id,
                'student_id' => $request->student_identifier,
            ]);

            // Validate required fields
            $request->validate([
                'event_id' => 'required|exists:events,id',
                'student_identifier' => 'required|string',
                'verification_method' => 'required|in:barcode,facial,manual',
            ]);

            // Get event
            $event = Event::findOrFail($request->event_id);

            // Get authenticated user
            $user = $request->user();
            if (!$user) {
                return response()->json(['message' => 'Not authenticated', 'error' => 'UNAUTHENTICATED'], 401);
            }

            // Get student from user relationship
            $student = $user->studentRecord;
            if (!$student) {
                // Try fallback: find by email
                $student = Student::where('email', $user->email)->first();
            }

            if (!$student) {
                return response()->json(['message' => 'Student record not found', 'error' => 'STUDENT_NOT_FOUND'], 404);
            }

            if ($student->status !== 'active') {
                return response()->json(['message' => 'Student account inactive', 'error' => 'STUDENT_INACTIVE'], 422);
            }

            // Check for duplicate
            $existing = Attendance::where('student_id', $student->id)
                ->where('event_id', $event->id)
                ->first();

            if ($existing) {
                return response()->json([
                    'message' => 'Already checked in',
                    'error' => 'ALREADY_CHECKED_IN'
                ], 422);
            }

            // Determine status (late or present)
            $now = Carbon::now();
            $eventStart = Carbon::parse($event->event_date->format('Y-m-d') . ' ' . $event->start_time);
            $status = $now->gt($eventStart) ? 'late' : 'present';

            // Create attendance record
            $attendance = Attendance::create([
                'student_id' => $student->id,
                'event_id' => $event->id,
                'check_in_time' => $now,
                'verification_method' => $request->verification_method,
                'location_lat' => $request->location_lat,
                'location_lng' => $request->location_lng,
                'status' => $status,
                'session' => 'full_day',
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            // Auto-generate fine if late
            if ($status === 'late') {
                Fine::create([
                    'student_id' => $student->id,
                    'event_id' => $event->id,
                    'academic_year_id' => $event->academic_year_id,
                    'semester' => '1st',
                    'period' => 'morning_in',
                    'violation_type' => 'late',
                    'amount' => 50.00,
                    'payment_status' => 'unpaid',
                    'description' => 'Late attendance fine for ' . $event->event_name,
                ]);
            }

            \Log::info('Check-in successful', [
                'student_id' => $student->student_id,
                'student_name' => $student->first_name . ' ' . $student->last_name,
                'event_id' => $event->id,
                'status' => $status,
            ]);

            return response()->json([
                'message' => 'Check-in successful',
                'status' => $status,
                'student_name' => $student->first_name . ' ' . $student->last_name,
                'student_id' => $student->student_id,
                'course' => $student->course,
                'year_level' => $student->year_level,
                'attendance' => $attendance,
            ], 201);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['message' => 'Validation failed', 'errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            \Log::error('Check-in error: ' . $e->getMessage());
            return response()->json(['message' => 'Check-in failed: ' . $e->getMessage(), 'error' => 'SERVER_ERROR'], 500);
        }
    }

    public function liveAttendance(int $eventId): JsonResponse
    {
        $attendances = Attendance::where('event_id', $eventId)
            ->with('student')
            ->orderByDesc('check_in_time')
            ->get();

        $stats = [
            'total' => $attendances->count(),
            'present' => $attendances->where('status', 'present')->count(),
            'late' => $attendances->where('status', 'late')->count(),
            'locationVerified' => $attendances->where('location_verified', true)->count(),
        ];

        return response()->json([
            'attendances' => $attendances,
            'stats' => $stats,
        ]);
    }

    public function index(): JsonResponse
    {
        $attendances = Cache::remember('attendance_logs', 300, function () {
            return Attendance::with(['student:id,student_id,first_name,last_name,course', 'event:id,event_name'])
                ->orderByDesc('check_in_time')
                ->get();
        });

        return response()->json($attendances);
    }

    public function reports(Request $request): JsonResponse
    {
        $period = $request->query('period', 'all');

        $start = match ($period) {
            'weekly'  => now()->startOfWeek(),
            'monthly' => now()->startOfMonth(),
            'yearly'  => now()->startOfYear(),
            default   => null,
        };

        [$trendSelect, $trendOrder] = match ($period) {
            'weekly', 'monthly' => ["DATE(check_in_time) as period_label", 'period_label'],
            default             => ["DATE_FORMAT(check_in_time, '%Y-%m') as period_label", 'period_label'],
        };

        $eventQuery  = fn () => $start ? Event::where('event_date', '>=', $start->toDateString()) : Event::query();
        $attendQuery = fn () => $start ? Attendance::where('check_in_time', '>=', $start) : Attendance::query();

        $totalStudents = Student::active()->count();
        $totalEvents   = $eventQuery()->count();
        $totalCheckins = $attendQuery()->count();
        $presentCount  = $attendQuery()->where('status', 'present')->count();
        $lateCount     = $attendQuery()->where('status', 'late')->count();

        $perEvent = $eventQuery()
            ->withCount(['attendances' => fn ($q) => $start ? $q->where('check_in_time', '>=', $start) : $q])
            ->orderByDesc('event_date')
            ->get()
            ->map(fn ($e) => [
                'event_name' => $e->event_name,
                'event_date' => $e->event_date->format('Y-m-d'),
                'attendees'  => $e->attendances_count,
            ]);

        $byCourse = $attendQuery()
            ->join('students', 'attendances.student_id', '=', 'students.id')
            ->selectRaw('students.course, COUNT(*) as total')
            ->groupBy('students.course')
            ->get();

        $trends = $attendQuery()
            ->selectRaw("$trendSelect, COUNT(*) as total")
            ->groupBy('period_label')
            ->orderBy($trendOrder)
            ->get()
            ->map(fn ($t) => ['month' => $t->period_label, 'total' => $t->total]);

        return response()->json([
            'totalStudents' => $totalStudents,
            'totalEvents'   => $totalEvents,
            'totalCheckins' => $totalCheckins,
            'presentCount'  => $presentCount,
            'lateCount'     => $lateCount,
            'perEvent'      => $perEvent,
            'byCourse'      => $byCourse,
            'monthlyTrends' => $trends,
        ]);
    }

    private function haversine(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadius = 6371000; // meters
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $earthRadius * $c;
    }

    /**
     * Determine semester based on event date
     * Philippine academic calendar:
     * - 1st Semester: August - December
     * - 2nd Semester: January - May  
     * - Summer: June - July
     */
    private function determineSemester(Carbon $eventDate): string
    {
        $month = $eventDate->month;
        
        if ($month >= 8 && $month <= 12) {
            return '1st';
        } elseif ($month >= 1 && $month <= 5) {
            return '2nd';
        } else {
            return 'summer';
        }
    }
}
