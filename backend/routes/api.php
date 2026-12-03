<?php

use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CacheController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\FineController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\TwoFactorController;
use App\Http\Controllers\AcademicYearController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\AttendanceReportController;
use Illuminate\Support\Facades\Route;

// Public auth routes (no CSRF required)
Route::get('/version-check', function() {
    return response()->json([
        'version' => 'LATEST-2026-12-03-17:00',
        'features' => ['dynamic-barcode', 'numeric-tokens', 'debug-logging'],
        'time' => now()->toDateTimeString()
    ]);
});

// Debug route - REMOVE IN PRODUCTION
Route::get('/debug/attendance-data', function () {
    $events = \App\Models\Event::with('attendances')->get();
    $students = \App\Models\Student::active()->count();
    
    $report = $events->map(function ($event) use ($students) {
        $attendances = $event->attendances;
        $presentCount = $attendances->where('status', 'present')->count();
        $lateCount = $attendances->where('status', 'late')->count();
        $absentCount = $students - $attendances->unique('student_id')->count();
        
        return [
            'id' => $event->id,
            'name' => $event->event_name,
            'date' => $event->event_date,
            'academic_year_id' => $event->academic_year_id,
            'has_academic_year' => $event->academic_year_id !== null,
            'attendances_count' => $attendances->count(),
            'present' => $presentCount,
            'late' => $lateCount,
            'absent' => $absentCount,
        ];
    });
    
    return response()->json([
        'total_events' => $events->count(),
        'total_students' => $students,
        'total_attendances' => \App\Models\Attendance::count(),
        'events' => $report,
    ]);
});

Route::post('/login', [AuthController::class, 'login']);
Route::post('/mobile/login', [AuthController::class, 'mobileLogin']);
Route::post('/register-student', [AuthController::class, 'registerStudent']);
Route::get('/announcements/public', [AnnouncementController::class, 'public']);
Route::get('/events/public', [EventController::class, 'publicUpcoming']); // Public upcoming events for landing page

// Google OAuth routes - DISABLED
// Route::get('/auth/google', [\App\Http\Controllers\GoogleAuthController::class, 'getGoogleAuthUrl']);
// Route::get('/auth/google/callback', [\App\Http\Controllers\GoogleAuthController::class, 'handleGoogleCallback']);
// Route::post('/auth/google/callback', [\App\Http\Controllers\GoogleAuthController::class, 'handleMobileGoogleSignIn']); // Web - creates officers
// Route::post('/auth/google', [\App\Http\Controllers\GoogleAuthController::class, 'handleMobileGoogleSignIn']); // Web - creates officers
// Route::post('/auth/google/mobile', [\App\Http\Controllers\GoogleAuthController::class, 'handleMobileAppGoogleSignIn']); // Mobile App - creates students

// Officer registration (public)
Route::post('/officer/register', [\App\Http\Controllers\OfficerRegistrationController::class, 'register']);
Route::get('/officer/verify-email/{token}', [\App\Http\Controllers\OfficerRegistrationController::class, 'verifyEmail']);
Route::post('/officer/resend-verification', [\App\Http\Controllers\OfficerRegistrationController::class, 'resendVerification']);

// Authenticated routes
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', [AuthController::class, 'user']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // 2FA (available to all authenticated users)
    Route::get('/user/two-factor-status', [TwoFactorController::class, 'status']);
    Route::post('/user/two-factor-authentication', [TwoFactorController::class, 'enable']);
    Route::post('/user/confirmed-two-factor-authentication', [TwoFactorController::class, 'confirm']);
    Route::delete('/user/two-factor-authentication', [TwoFactorController::class, 'disable']);
    Route::get('/user/two-factor-qr-code', [TwoFactorController::class, 'qrCode']);
    Route::get('/user/two-factor-recovery-codes', [TwoFactorController::class, 'recoveryCodes']);

    // Check-in (available to all authenticated users - students, officers, admins)
    Route::post('/checkin', [AttendanceController::class, 'processCheckin']);
    
    // Dynamic Barcode (Student only)
    Route::post('/student/barcode/generate', [\App\Http\Controllers\DynamicBarcodeController::class, 'generate']);
    Route::get('/student/barcode/status', [\App\Http\Controllers\DynamicBarcodeController::class, 'status']);
    Route::post('/student/barcode/regenerate', [\App\Http\Controllers\DynamicBarcodeController::class, 'regenerate']);

    // Presence Monitoring (available to all authenticated users)
    Route::get('/presence/my-status', [\App\Http\Controllers\PresenceMonitoringController::class, 'getMyPresenceStatus']);
    Route::post('/presence/quick-check', [\App\Http\Controllers\PresenceMonitoringController::class, 'quickPresenceCheck']);
    Route::post('/presence/auto-update', [\App\Http\Controllers\PresenceMonitoringController::class, 'automaticLocationUpdate']);
    Route::post('/presence/record', [\App\Http\Controllers\PresenceMonitoringController::class, 'recordPresence']);

    // Officer and admin routes
    Route::middleware('role:officer,admin')->group(function () {
        Route::post('/register', [AuthController::class, 'register']);
        Route::get('/dashboard', [AuthController::class, 'dashboard']);
        Route::post('/user-profile-image', [AuthController::class, 'uploadUserProfileImage']);
        Route::put('/user-password', [AuthController::class, 'updateUserPassword']);
        Route::get('/users', [AuthController::class, 'getUsers']);
        Route::get('/users/archived', [AuthController::class, 'getArchivedUsers']);
        Route::put('/users/{id}', [AuthController::class, 'updateUser']);
        Route::delete('/users/{id}', [AuthController::class, 'archiveUser']);
        Route::post('/users/{id}/restore', [AuthController::class, 'restoreUser']);

        // Students
        Route::get('/students', [StudentController::class, 'index']);
        Route::post('/students', [StudentController::class, 'store']);
        Route::get('/students/search', [StudentController::class, 'search']);
        Route::get('/students/faces', [StudentController::class, 'getFaceData']);
        Route::get('/students/archived', [StudentController::class, 'archived']);
        Route::post('/students/check-barcode', [StudentController::class, 'checkBarcodeUniqueness']);
        Route::get('/students/{id}', [StudentController::class, 'show']);
        Route::put('/students/{id}', [StudentController::class, 'update']);
        Route::delete('/students/{id}', [StudentController::class, 'destroy']);
        Route::post('/students/{id}/restore', [StudentController::class, 'restore']);
        Route::post('/students/{id}/face', [StudentController::class, 'saveFaceData']);
        Route::post('/students/{id}/regenerate-barcode', [StudentController::class, 'regenerateBarcode']);

        // Events
        Route::get('/events', [EventController::class, 'index']);
        Route::post('/events', [EventController::class, 'store']);
        Route::get('/events/active', [EventController::class, 'active']);
        Route::get('/events/analytics', [EventController::class, 'allAnalytics']);
        Route::get('/events/{id}', [EventController::class, 'show']);
        Route::get('/events/{id}/analytics', [EventController::class, 'analytics']);
        Route::get('/events/{id}/barcode', [EventController::class, 'getDynamicBarcode']);
        Route::post('/events/{id}/barcode/refresh', [EventController::class, 'refreshBarcode']);
        Route::put('/events/{id}', [EventController::class, 'update']);
        Route::delete('/events/{id}', [EventController::class, 'destroy']);

        // Attendance (admin/officer only)
        Route::get('/attendance/live/{eventId}', [AttendanceController::class, 'liveAttendance']);
        Route::get('/attendance', [AttendanceController::class, 'index']);
        Route::get('/reports', [AttendanceController::class, 'reports']);

        // Presence Monitoring (admin/officer only)
        Route::get('/presence/event/{event}/monitor', [\App\Http\Controllers\PresenceMonitoringController::class, 'getEventMonitoring']);
        Route::get('/presence/event/{event}/needing-check', [\App\Http\Controllers\PresenceMonitoringController::class, 'getStudentsNeedingCheck']);
        Route::post('/presence/event/{event}/check-now', [\App\Http\Controllers\PresenceMonitoringController::class, 'monitorEvent']);
        Route::post('/presence/event/{event}/finalize', [\App\Http\Controllers\PresenceMonitoringController::class, 'finalizeEvent']);
        Route::get('/presence/attendance/{attendance}/history', [\App\Http\Controllers\PresenceMonitoringController::class, 'getPresenceHistory']);

        // Fines Management (admin/officer only)
        Route::get('/fines', [FineController::class, 'index']);
        Route::get('/fines/statistics', [FineController::class, 'statistics']);
        Route::get('/fines/report', [FineController::class, 'report']);
        Route::post('/fines/{fine}/pay', [FineController::class, 'markAsPaid']);
        Route::post('/fines/{fine}/waive', [FineController::class, 'waive']);
        Route::post('/fines/{fine}/discount', [FineController::class, 'applyDiscount']);
        Route::delete('/fines/{fine}/discount', [FineController::class, 'removeDiscount']);
        Route::post('/fines/bulk-discount', [FineController::class, 'applyBulkDiscount']);
        Route::post('/fines/semester-discount', [FineController::class, 'applySemesterDiscount']);
        Route::get('/fines/semester-statistics', [FineController::class, 'semesterStatistics']);

        // Academic Years Management (admin/officer only)
        Route::get('/academic-years', [AcademicYearController::class, 'index']);
        Route::get('/academic-years/active', [AcademicYearController::class, 'active']);
        Route::post('/academic-years', [AcademicYearController::class, 'store']);
        Route::get('/academic-years/{id}', [AcademicYearController::class, 'show']);
        Route::put('/academic-years/{id}', [AcademicYearController::class, 'update']);
        Route::post('/academic-years/{id}/activate', [AcademicYearController::class, 'activate']);
        Route::post('/academic-years/{id}/archive', [AcademicYearController::class, 'archive']);
        Route::delete('/academic-years/{id}', [AcademicYearController::class, 'destroy']);

        // System Settings (admin/officer only)
        Route::get('/settings/system', [\App\Http\Controllers\Settings\SystemSettingsController::class, 'index']);
        Route::get('/settings/active-academic-year', [\App\Http\Controllers\Settings\SystemSettingsController::class, 'getActiveAcademicYear']);
        Route::post('/settings/active-academic-year', [\App\Http\Controllers\Settings\SystemSettingsController::class, 'setActiveAcademicYear']);

        // Reports (admin/officer only)
        Route::get('/reports/event/{id}/pdf', [ReportController::class, 'exportPDF']);
        Route::get('/reports/event/{id}/excel', [ReportController::class, 'exportExcel']);
        Route::get('/reports/student/{id}/pdf', [ReportController::class, 'studentReport']);
        Route::get('/reports/summary/pdf', [ReportController::class, 'summaryReport']);

        // Attendance Reports (admin/officer only)
        Route::get('/attendance-report/event/{id}', [AttendanceReportController::class, 'getEventAttendanceReport']);
        Route::get('/attendance-report/overall', [AttendanceReportController::class, 'getOverallAttendanceReport']);
        Route::get('/attendance-report/student/{id}', [AttendanceReportController::class, 'getStudentAttendanceReport']);

        // Audit Logs (admin only)
        Route::middleware('role:admin')->group(function () {
            Route::get('/audit-logs', [AuditLogController::class, 'index']);
            Route::post('/cache/clear', [CacheController::class, 'clear']);

            // Announcements
            Route::get('/announcements', [AnnouncementController::class, 'index']);
            Route::post('/announcements', [AnnouncementController::class, 'store']);
            Route::put('/announcements/{id}', [AnnouncementController::class, 'update']);
            Route::delete('/announcements/{id}', [AnnouncementController::class, 'destroy']);
            Route::post('/announcements/sync-events', function () {
                \App\Services\EventAnnouncementService::syncAllEventAnnouncements();
                return response()->json(['message' => 'Event announcements synced successfully.']);
            });

            // Officer Registration Management (admin only)
            Route::get('/officer-registrations', [\App\Http\Controllers\OfficerRegistrationController::class, 'getAllRegistrations']);
            Route::get('/officer-registrations/pending', [\App\Http\Controllers\OfficerRegistrationController::class, 'getPendingRegistrations']);
            Route::post('/officer-registrations/{id}/approve', [\App\Http\Controllers\OfficerRegistrationController::class, 'approve']);
            Route::post('/officer-registrations/{id}/reject', [\App\Http\Controllers\OfficerRegistrationController::class, 'reject']);
        });
    });

    // Student routes (accessible with Student model tokens)
    Route::get('/student-dashboard', [AuthController::class, 'studentDashboard']);
    Route::get('/student-attendance', [AuthController::class, 'studentAttendance']);
    Route::get('/student-events', [AuthController::class, 'studentEvents']);
    Route::get('/student-profile', [AuthController::class, 'studentProfile']);
    Route::put('/student-profile', [AuthController::class, 'updateStudentProfile']);
    Route::put('/student-password', [AuthController::class, 'updateStudentPassword']);
    Route::post('/student-profile-image', [AuthController::class, 'uploadProfileImage']);
    Route::post('/student/enroll-face', [StudentController::class, 'enrollFace']);
    
    // Student fines
    Route::get('/student-fines', [FineController::class, 'studentFines']);
});
