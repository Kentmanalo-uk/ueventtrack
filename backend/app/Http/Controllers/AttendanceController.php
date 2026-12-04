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
        // Debug logging to file
        file_put_contents(storage_path('logs/checkin-debug.log'), 
            date('Y-m-d H:i:s') . " - Request received\n" . 
            "Data: " . json_encode($request->all()) . "\n\n", 
            FILE_APPEND
        );
        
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
        
        // Check if event_barcode is provided (dynamic barcode scanning)
        $eventIdentifier = $request->event_barcode ?? $request->event_id;
        $eventId = null;
        
        \Log::info('Processing check-in request', [
            'event_identifier' => $eventIdentifier,
            'identifier_length' => strlen($eventIdentifier),
            'has_event_barcode' => $request->filled('event_barcode'),
            'has_event_id' => $request->filled('event_id'),
            'student_identifier' => $request->student_identifier,
            'is_numeric' => is_numeric($eventIdentifier),
            'value_check' => $eventIdentifier > 10000 ? 'large_number' : 'normal_id',
        ]);
        
        // If event_barcode is provided, validate it as a dynamic token
        if ($request->filled('event_barcode')) {
            try {
                $eventResult = \App\Services\EventDynamicBarcodeService::validateEventBarcode($eventIdentifier);
                
                if ($eventResult === null || !$eventResult['valid']) {
                    \Log::warning('Check-in failed: Invalid or expired event barcode', [
                        'token_preview' => substr($eventIdentifier, 0, 20),
                        'student_identifier' => $request->student_identifier,
                        'validation_result' => $eventResult,
                    ]);
                    
                    return response()->json([
                        'message' => $eventResult['message'] ?? 'Invalid event barcode. Please scan the latest barcode displayed by the organizer.',
                        'error' => $eventResult['reason'] ?? 'INVALID_EVENT_BARCODE',
                    ], 422);
                }
                
                $eventId = $eventResult['event_id'];
            } catch (\Exception $e) {
                \Log::error('EventDynamicBarcodeService error', [
                    'error' => $e->getMessage(),
                    'eventIdentifier' => $eventIdentifier,
                ]);
                
                return response()->json([
                    'message' => 'Service temporarily unavailable. Please try again.',
                    'error' => 'SERVICE_ERROR',
                ], 500);
            }
        } else {
            // Legacy: event_id provided directly
            $eventId = $request->event_id;
            
            // Check if this looks like a dynamic barcode (11-15 digits) sent as event_id by mistake
            if (is_numeric($eventId) && strlen($eventId) >= 11 && strlen($eventId) <= 15) {
                \Log::info('Numeric token detected in event_id field, treating as dynamic barcode', [
                    'token' => $eventId,
                    'token_length' => strlen($eventId),
                ]);
                
                try {
                    // Try to validate as dynamic barcode
                    $eventResult = \App\Services\EventDynamicBarcodeService::validateEventBarcode($eventId);
                    
                    if ($eventResult && $eventResult['valid']) {
                        $eventId = $eventResult['event_id'];
                        \Log::info('Successfully validated as dynamic barcode', [
                            'event_id' => $eventId,
                        ]);
                    } else {
                        // Not a valid dynamic barcode, return error
                        \Log::warning('Token looks like dynamic barcode but validation failed', [
                            'token' => $eventId,
                        ]);
                        
                        return response()->json([
                            'message' => 'Invalid or expired event barcode. Please scan the latest barcode from the display.',
                            'error' => 'BARCODE_VALIDATION_FAILED',
                            'help' => 'Make sure to scan the barcode currently displayed on the screen, not an old screenshot.',
                        ], 422);
                    }
                } catch (\Exception $e) {
                    \Log::error('EventDynamicBarcodeService validation error', [
                        'error' => $e->getMessage(),
                        'eventId' => $eventId,
                    ]);
                    
                    // Skip dynamic validation, treat as regular event_id
                    \Log::info('Skipping dynamic validation, treating as regular event ID');
                }
            }
            // Check if this looks like a misread barcode (very large number, not a real event ID or token)
            else if (is_numeric($eventId) && $eventId > 10000 && strlen($eventId) < 11) {
                \Log::warning('Check-in failed: Possible barcode scanning issue', [
                    'scanned_value' => $eventId,
                    'student_identifier' => $request->student_identifier,
                    'note' => 'Large numeric value suggests mobile app scanned barcode display value instead of encoded data',
                ]);
                
                return response()->json([
                    'message' => 'Invalid event barcode. Please update your mobile app to the latest version for dynamic barcode support.',
                    'error' => 'BARCODE_FORMAT_ERROR',
                    'scanned_id' => $eventId,
                    'help' => 'The app needs to send event_barcode parameter instead of event_id for dynamic barcodes.',
                ], 400);
            }
            else if (!Event::where('id', $eventId)->exists()) {
                \Log::warning('Check-in failed: Event does not exist', [
                    'event_id' => $eventId,
                    'student_identifier' => $request->student_identifier,
                    'scanned_value' => $eventIdentifier,
                ]);
                
                return response()->json([
                    'message' => 'The scanned event (ID: ' . $eventId . ') does not exist. Please scan a valid barcode from the event organizer.',
                    'error' => 'EVENT_NOT_FOUND',
                    'scanned_id' => $eventId,
                ], 404);
            }
        }
        
        $request->validate([
            'student_identifier' => 'required|string',
            'event_id' => 'required_without:event_barcode|exists:events,id',
            'event_barcode' => 'required_without:event_id|string',
            'verification_method' => 'required|in:barcode,facial,manual',
            'location_lat' => 'nullable|numeric',
            'location_lng' => 'nullable|numeric',
        ]);

        $event = Event::findOrFail($eventId);

        // Find student by dynamic token first, then fallback to static barcode
        $student = null;
        $usedDynamicBarcode = false;
        
        // Try dynamic barcode validation first
        try {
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
        } catch (\Exception $e) {
            \Log::error('DynamicBarcodeService error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'student_identifier' => $request->student_identifier,
            ]);
            
            // Continue without dynamic barcode - fallback to regular authentication
            \Log::info('Falling back to regular student authentication');
        }
        
        // Fallback to static barcode/student_id/email or use authenticated user
        if (!$student) {
            // If student_identifier is 'authenticated', get student from auth token
            if ($request->student_identifier === 'authenticated') {
                $user = $request->user();
                
                \Log::info('Attempting authenticated check-in', [
                    'user_id' => $user ? $user->id : 'NO_USER',
                    'user_role' => $user ? $user->role : 'NO_ROLE',
                    'user_email' => $user ? $user->email : 'NO_EMAIL',
                    'student_record_id' => $user ? $user->student_record_id : null,
                ]);
                
                if (!$user) {
                    return response()->json([
                        'message' => 'Not authenticated. Please login first.',
                        'error' => 'UNAUTHENTICATED'
                    ], 401);
                }
                
                if ($user->role !== 'student') {
                    return response()->json([
                        'message' => 'Only students can check in to events.',
                        'error' => 'INVALID_ROLE'
                    ], 403);
                }
                
                // Get student record from user relationship
                $student = $user->studentRecord;
                
                // Fallback: try by email if relationship doesn't work
                if (!$student) {
                    $student = Student::where('email', $user->email)->first();
                }
                
                if (!$student) {
                    return response()->json([
                        'message' => 'Your account is not linked to a student record. Please contact the administrator.',
                        'error' => 'STUDENT_RECORD_NOT_FOUND'
                    ], 404);
                }
            } else {
                // Try to find by student_id, barcode, or email
                $student = Student::where('student_id', $request->student_identifier)
                    ->orWhere('barcode', $request->student_identifier)
                    ->orWhere('email', $request->student_identifier)
                    ->first();
            }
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

        // Validate check-in window for half-day events - DISABLED TO ALLOW 24/7 CHECK-INS
        $now = Carbon::now();
        
        /* COMMENTED OUT - Allow check-ins anytime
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
        */ // END COMMENTED OUT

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
            // Map event type to valid period enum values
            $periodMap = [
                'morning' => 'morning_in',
                'afternoon' => 'afternoon_in',
                'whole_day' => 'morning_in',  // Default to morning for whole day events
                'full_day' => 'morning_in',
            ];
            
            $period = $periodMap[$event->event_type] ?? 'morning_in';
            
            \App\Models\Fine::create([
                'student_id' => $student->id,
                'event_id' => $event->id,
                'academic_year_id' => $event->academic_year_id,
                'semester' => $this->determineSemester(Carbon::parse($event->event_date)),
                'period' => $period,
                'violation_type' => 'late',
                'amount' => 50.00, // ₱50 fine for late attendance
                'payment_status' => 'unpaid',
                'description' => 'Late attendance fine for ' . $event->event_name,
            ]);

            \Log::info('Fine created for late check-in', [
                'student_id' => $student->student_id,
                'event_id' => $request->event_id,
                'event_name' => $event->event_name,
                'amount' => 50.00,
                'period' => $period,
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
