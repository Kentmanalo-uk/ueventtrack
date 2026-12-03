<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Services\DynamicBarcodeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DynamicBarcodeController extends Controller
{
    /**
     * Generate a new dynamic barcode for authenticated student
     */
    public function generate(Request $request): JsonResponse
    {
        $user = $request->user();
        
        // Ensure user is a student
        if ($user->role !== 'student' || !$user->student_record_id) {
            return response()->json([
                'message' => 'Only students can generate dynamic barcodes'
            ], 403);
        }
        
        $student = Student::find($user->student_record_id);
        
        if (!$student) {
            return response()->json([
                'message' => 'Student record not found'
            ], 404);
        }
        
        if ($student->status !== 'active') {
            return response()->json([
                'message' => 'Your account is inactive. Please contact administrator.'
            ], 422);
        }
        
        // Generate dynamic barcode (5 minute expiry)
        $token = DynamicBarcodeService::generateDynamicBarcode($student, 5);
        
        return response()->json([
            'token' => $token,
            'expires_at' => $student->barcode_token_expires_at,
            'expires_in_minutes' => 5,
            'message' => 'Dynamic barcode generated. This code will expire in 5 minutes and can only be used once.'
        ]);
    }
    
    /**
     * Check status of current dynamic barcode
     */
    public function status(Request $request): JsonResponse
    {
        $user = $request->user();
        
        if ($user->role !== 'student' || !$user->student_record_id) {
            return response()->json([
                'message' => 'Only students can check barcode status'
            ], 403);
        }
        
        $student = Student::find($user->student_record_id);
        
        if (!$student) {
            return response()->json([
                'message' => 'Student record not found'
            ], 404);
        }
        
        $isValid = DynamicBarcodeService::isBarcodeValid($student);
        $remainingMinutes = DynamicBarcodeService::getRemainingMinutes($student);
        
        return response()->json([
            'has_active_barcode' => $isValid,
            'expires_at' => $student->barcode_token_expires_at,
            'remaining_minutes' => $remainingMinutes,
            'scan_count' => $student->barcode_scan_count,
        ]);
    }
    
    /**
     * Regenerate barcode (force new token)
     */
    public function regenerate(Request $request): JsonResponse
    {
        $user = $request->user();
        
        if ($user->role !== 'student' || !$user->student_record_id) {
            return response()->json([
                'message' => 'Only students can regenerate barcodes'
            ], 403);
        }
        
        $student = Student::find($user->student_record_id);
        
        if (!$student) {
            return response()->json([
                'message' => 'Student record not found'
            ], 404);
        }
        
        // Invalidate old barcode
        DynamicBarcodeService::invalidateBarcode($student);
        
        // Generate new one
        $token = DynamicBarcodeService::generateDynamicBarcode($student, 5);
        
        return response()->json([
            'token' => $token,
            'expires_at' => $student->barcode_token_expires_at,
            'expires_in_minutes' => 5,
            'message' => 'New dynamic barcode generated. Previous code is now invalid.'
        ]);
    }
}
