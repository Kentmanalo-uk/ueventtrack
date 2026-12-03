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
        // Rate limiting: Prevent rapid scanning attempts (max 3 attempts per minute per IP)
        $clientIp = $request->ip();
        $rateLimitKey = 'checkin_attempts:' . $clientIp;
        $attempts = Cache::get($rateLimitKey, 0);
        
        if ($attempts >= 5) {
            \Log::warning('Check-in blocked: Rate limit exceeded', [
                'ip' => $clientIp,
                'attempts' => $attempts,
            ]);
            
            return response()->json([
                'message' => 'Too many check-in attempts. Please wait a moment before trying again.',
                'error' => 'RATE_LIMIT_EXCEEDED'
            ], 429);
        }
        
        // Increment rate limit counter
        Cache::put($rateLimitKey, $attempts + 1, now()->addMinutes(1));
        
        // First, check if the event exists before validation
        $eventId = $request->event_id;
        
        if (!$eventId || !Event::where('id', $eventId)->exists()) {
            \Log::warning('Check-in failed: Event does not exist', [
                'event_id' => $eventId,
                'student_identifier' => $request->student_identifier,
            ]);
            
            return response()->json([
                'message' => 'This event does not exist. Please scan the correct barcode from the organizer.',
                'error' => 'EVENT_NOT_FOUND',
                'event_id_scanned' => $eventId,
            ], 404);
        }
        
        $request->validate([
            'student_identifier' => 'required|string',
            'event_id' => 'required|exists:events,id',
            'verification_method' => 'required|in:barcode,facial,manual',
            'location_lat' => 'nullable|numeric',
            'location_lng' => 'nullable|numeric',
        ]);

        $event = Event::findOrFail($request->event_id);

        // Find student by dynamic token first, then fallback to static barcode
        $student = null;
        $usedDynamicBarcode = false;
        
        // Try dynamic barcode validation first
        $dynamicResult = \App\Services\DynamicBarcodeService::validateDynamicBarcode($request->student_identifier);
        
        if ($dynamicResult && $dynamicResult['valid']) {
            $student = $dynamicResult['student'];
            $usedDynamicBarcode = true;
            
            \Log::info('Dynamic barcode used for check-in', [
                'student_id' => $student->student_id,
                'student_name' => $student->first_name . ' ' . $student->last_name,
            ]);
        } else if ($dynamicResult && !$dynamicResult['valid']) {
            // Dynamic barcode exists but invalid (expired or reused)
            $student = Student::find($dynamicResult['student_id']);
            
            return response()->json([
                'message' => $dynamicResult['reason'] === 'TOKEN_EXPIRED' 
                    ? 'Your barcode has expired. Please generate a new one from your student portal.'
                    : 'This barcode has already been used or is invalid. Please generate a new one.',
                'error' => $dynamicResult['reason'],
                'student_name' => $student ? $student->first_name . ' ' . $student->last_name : null,
            ], 422);
        }
        
        // Fallback to static barcode/student_id/email
        if (!$student) {
            $student = Student::where('student_id', $request->student_identifier)
                ->orWhere('barcode', $request->student_identifier)
                ->orWhere('email', $request->student_identifier)
                ->first();
        }

        if (!$student) {
            // Log failed attempt
            \Log::warning('Check-in failed: Student not found', [
                'identifier' => $request->student_identifier,
                'event_id' => $request->event_id,
                'method' => $request->verification_method,
            ]);
            
            return response()->json([
                'message' => 'Student not found. Please verify your ID or barcode.',
                'error' => 'STUDENT_NOT_FOUND'
            ], 404);
        }

        if ($student->status !== 'active') {
            // Log inactive student attempt
            \Log::warning('Check-in failed: Inactive student', [
                'student_id' => $student->student_id,
                'student_name' => $student->first_name . ' ' . $student->last_name,
                'event_id' => $request->event_id,
            ]);
            
            return response()->json([
                'message' => 'Student account is inactive. Please contact the administrator.',
                'error' => 'STUDENT_INACTIVE'
            ], 422);
        }

        // Check for duplicate check-in (ONE BARCODE :: ONE STUDENT per event)
        $existing = Attendance::where('student_id', $student->id)
            ->where('event_id', $event->id)
            ->first();

        if ($existing) {
            // Check cooldown period (prevent immediate re-scan attempts within 5 minutes)
            $cooldownMinutes = 5;
            $timeSinceCheckin = $existing->check_in_time->diffInMinutes(now());
            
            if ($timeSinceCheckin < $cooldownMinutes) {
                // Log suspicious duplicate attempt
                \Log::warning('Check-in blocked: Cooldown period active', [
                    'student_id' => $student->student_id,
                    'student_name' => $student->first_name . ' ' . $student->last_name,
                    'event_id' => $request->event_id,
                    'event_name' => $event->event_name,
                    'original_checkin' => $existing->check_in_time,
                    'time_since_checkin' => $timeSinceCheckin . ' minutes',
                    'ip_address' => $clientIp,
                ]);
            }
            
            // Log duplicate attempt
            \Log::info('Check-in blocked: Duplicate attempt', [
                'student_id' => $student->student_id,
                'student_name' => $student->first_name . ' ' . $student->last_name,
                'event_id' => $request->event_id,
                'event_name' => $event->event_name,
                'original_checkin' => $existing->check_in_time,
                'verification_method' => $request->verification_method,
                'ip_address' => $clientIp,
            ]);
            
            return response()->json([
                'message' => 'You have already checked in for this event.',
                'error' => 'ALREADY_CHECKED_IN',
                'details' => [
                    'student_name' => $student->first_name . ' ' . $student->last_name,
                    'event_name' => $event->event_name,
                    'original_checkin_time' => $existing->check_in_time->format('M d, Y h:i A'),
                    'status' => $existing->status,
                ]
            ], 422);
        }

        // Validate check-in window for half-day events
        $now = Carbon::now();
        
        if ($event->check_in_start && $event->check_in_end) {
            $eventDate = Carbon::parse($event->event_date);
            $checkInStart = Carbon::parse($eventDate->format('Y-m-d') . ' ' . $event->check_in_start);
            $checkInEnd = Carbon::parse($eventDate->format('Y-m-d') . ' ' . $event->check_in_end);
            
            // Reject if outside allowed window
            if ($now->lt($checkInStart) || $now->gt($checkInEnd)) {
                $eventTypeLabel = str_replace('_', ' ', ucfirst($event->event_type));
                
                \Log::warning('Check-in failed: Outside allowed time window', [
                    'student_id' => $student->student_id,
                    'student_name' => $student->first_name . ' ' . $student->last_name,
                    'event_id' => $request->event_id,
                    'event_name' => $event->event_name,
                    'event_type' => $event->event_type,
                    'check_in_window' => $checkInStart->format('h:i A') . ' - ' . $checkInEnd->format('h:i A'),
                    'attempted_time' => $now->format('h:i A'),
                ]);
                
                return response()->json([
                    'message' => "Check-in not allowed at this time. This is a {$eventTypeLabel} event.",
                    'error' => 'OUTSIDE_CHECK_IN_WINDOW',
                    'details' => [
                        'event_type' => $event->event_type,
                        'event_type_label' => $eventTypeLabel,
                        'allowed_window_start' => $checkInStart->format('h:i A'),
                        'allowed_window_end' => $checkInEnd->format('h:i A'),
                        'current_time' => $now->format('h:i A'),
                    ]
                ], 422);
            }
        }

        // Determine late status and session
        $eventStart = Carbon::parse($event->event_date->format('Y-m-d') . ' ' . $event->start_time);
        $status = $now->gt($eventStart) ? 'late' : 'present';
        
        // Determine session if event has sessions enabled
        $session = 'full_day';
        $sessionStatus = $status;
        $sessionCheckIn = null;
        
        if ($event->has_sessions) {
            $currentTime = $now->format('H:i:s');
            
            // Check if in morning session window
            if ($event->morning_check_in_start && $event->morning_check_in_end) {
                if ($currentTime >= $event->morning_check_in_start && $currentTime <= $event->morning_check_in_end) {
                    $session = 'morning';
                    $sessionCheckIn = 'morning_check_in';
                    
                    // Check if late for morning
                    $morningStart = Carbon::parse($event->event_date->format('Y-m-d') . ' ' . $event->morning_start);
                    $sessionStatus = $now->gt($morningStart) ? 'late' : 'present';
                }
            }
            
            // Check if in afternoon session window
            if ($event->afternoon_check_in_start && $event->afternoon_check_in_end) {
                if ($currentTime >= $event->afternoon_check_in_start && $currentTime <= $event->afternoon_check_in_end) {
                    $session = 'afternoon';
                    $sessionCheckIn = 'afternoon_check_in';
                    
                    // Check if late for afternoon
                    $afternoonStart = Carbon::parse($event->event_date->format('Y-m-d') . ' ' . $event->afternoon_start);
                    $sessionStatus = $now->gt($afternoonStart) ? 'late' : 'present';
                }
            }
        }

        $attendanceData = [
            'student_id' => $student->id,
            'event_id' => $event->id,
            'check_in_time' => Carbon::now(),
            'verification_method' => $request->verification_method,
            'location_lat' => $request->location_lat,
            'location_lng' => $request->location_lng,
            'location_verified' => $locationVerified,
            'status' => $status,
            'session' => $session,
            'ip_address' => $clientIp,
            'user_agent' => $request->userAgent(),
        ];
        
        // Set session-specific check-in time
        if ($sessionCheckIn === 'morning_check_in') {
            $attendanceData['morning_check_in'] = Carbon::now();
            $attendanceData['morning_status'] = $sessionStatus;
        } elseif ($sessionCheckIn === 'afternoon_check_in') {
            $attendanceData['afternoon_check_in'] = Carbon::now();
            $attendanceData['afternoon_status'] = $sessionStatus;
        }

        $attendance = Attendance::create($attendanceData);
        
        // Invalidate dynamic barcode after successful use (one-time use)
        if ($usedDynamicBarcode) {
            \App\Services\DynamicBarcodeService::invalidateBarcode($student);
            
            \Log::info('Dynamic barcode invalidated after successful check-in', [
                'student_id' => $student->student_id,
                'event_id' => $request->event_id,
            ]);
        }

        // Auto-generate fine for late check-in
        if ($status === 'late') {
            \App\Models\Fine::create([
                'student_id' => $student->id,
                'event_id' => $event->id,
                'academic_year_id' => $event->academic_year_id,
                'semester' => $this->determineSemester(Carbon::parse($event->event_date)),
                'period' => $event->event_type ?? 'whole_day',
                'violation_type' => 'late',
                'amount' => 25.00, // ₱25 fine for late attendance
                'payment_status' => 'unpaid',
            ]);

            \Log::info('Fine created for late check-in', [
                'student_id' => $student->student_id,
                'event_id' => $request->event_id,
                'amount' => 25.00,
            ]);
        }

        // Log successful check-in
        \Log::info('Check-in successful', [
            'student_id' => $student->student_id,
            'student_name' => $student->first_name . ' ' . $student->last_name,
            'event_id' => $request->event_id,
            'event_name' => $event->event_name,
            'status' => $status,
            'verification_method' => $request->verification_method,
            'location_verified' => $locationVerified,
        ]);

        // Clear attendance cache
        Cache::forget('attendance_logs');

        // Auto-update event status to ongoing
        if ($event->status === 'upcoming') {
            $event->update(['status' => 'ongoing']);
        }

        $attendance->load('student');

        return response()->json([
            'attendance' => $attendance,
            'message' => 'Check-in successful.',
            'status' => $status,
            'student_name' => $student->first_name . ' ' . $student->last_name,
            'student_id' => $student->student_id,
            'course' => $student->course,
            'year_level' => $student->year_level,
        ], 201);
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
