<?php

namespace App\Services;

use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DynamicBarcodeService
{
    /**
     * Generate a time-limited dynamic barcode for a student
     * 
     * @param Student $student
     * @param int $expiryMinutes
     * @return string
     */
    public static function generateDynamicBarcode(Student $student, int $expiryMinutes = 5): string
    {
        // Generate unique token combining student ID, timestamp, and random string
        $timestamp = now()->timestamp;
        $randomString = Str::random(16);
        
        // Create token: STUDENT_ID|TIMESTAMP|RANDOM|SIGNATURE
        $baseString = "{$student->id}|{$timestamp}|{$randomString}";
        $signature = hash_hmac('sha256', $baseString, config('app.key'));
        
        // Final token format
        $token = base64_encode("{$baseString}|{$signature}");
        
        // Store token in database with expiry
        $student->update([
            'barcode_token' => $token,
            'barcode_token_expires_at' => now()->addMinutes($expiryMinutes),
        ]);
        
        return $token;
    }
    
    /**
     * Validate and decode a dynamic barcode
     * 
     * @param string $token
     * @return array|null Returns ['student_id' => int, 'valid' => bool] or null
     */
    public static function validateDynamicBarcode(string $token): ?array
    {
        try {
            // Decode token
            $decoded = base64_decode($token);
            $parts = explode('|', $decoded);
            
            if (count($parts) !== 4) {
                \Log::warning('Dynamic barcode validation failed: Invalid format', ['token' => substr($token, 0, 20)]);
                return null;
            }
            
            [$studentId, $timestamp, $randomString, $providedSignature] = $parts;
            
            // Verify signature
            $baseString = "{$studentId}|{$timestamp}|{$randomString}";
            $expectedSignature = hash_hmac('sha256', $baseString, config('app.key'));
            
            if (!hash_equals($expectedSignature, $providedSignature)) {
                \Log::warning('Dynamic barcode validation failed: Invalid signature', [
                    'student_id' => $studentId,
                    'token' => substr($token, 0, 20)
                ]);
                return null;
            }
            
            // Find student
            $student = Student::find($studentId);
            
            if (!$student) {
                \Log::warning('Dynamic barcode validation failed: Student not found', [
                    'student_id' => $studentId
                ]);
                return null;
            }
            
            // Check if token matches what's stored
            if ($student->barcode_token !== $token) {
                \Log::warning('Dynamic barcode validation failed: Token mismatch (old/reused token)', [
                    'student_id' => $studentId,
                    'student_name' => $student->first_name . ' ' . $student->last_name,
                ]);
                return ['student_id' => $studentId, 'valid' => false, 'reason' => 'TOKEN_EXPIRED_OR_REUSED'];
            }
            
            // Check expiry
            if (!$student->barcode_token_expires_at || now()->gt($student->barcode_token_expires_at)) {
                \Log::warning('Dynamic barcode validation failed: Token expired', [
                    'student_id' => $studentId,
                    'student_name' => $student->first_name . ' ' . $student->last_name,
                    'expired_at' => $student->barcode_token_expires_at,
                ]);
                return ['student_id' => $studentId, 'valid' => false, 'reason' => 'TOKEN_EXPIRED'];
            }
            
            // Increment scan count
            $student->increment('barcode_scan_count');
            
            \Log::info('Dynamic barcode validated successfully', [
                'student_id' => $studentId,
                'student_name' => $student->first_name . ' ' . $student->last_name,
                'scan_count' => $student->barcode_scan_count,
            ]);
            
            return [
                'student_id' => $studentId,
                'valid' => true,
                'student' => $student,
            ];
            
        } catch (\Exception $e) {
            \Log::error('Dynamic barcode validation error', [
                'error' => $e->getMessage(),
                'token' => substr($token, 0, 20)
            ]);
            return null;
        }
    }
    
    /**
     * Invalidate a student's current barcode (after successful scan)
     * 
     * @param Student $student
     * @return void
     */
    public static function invalidateBarcode(Student $student): void
    {
        $student->update([
            'barcode_token' => null,
            'barcode_token_expires_at' => null,
        ]);
        
        \Log::info('Dynamic barcode invalidated after use', [
            'student_id' => $student->id,
            'student_name' => $student->first_name . ' ' . $student->last_name,
        ]);
    }
    
    /**
     * Check if student's barcode is still valid
     * 
     * @param Student $student
     * @return bool
     */
    public static function isBarcodeValid(Student $student): bool
    {
        return $student->barcode_token 
            && $student->barcode_token_expires_at 
            && now()->lt($student->barcode_token_expires_at);
    }
    
    /**
     * Get remaining time for barcode validity
     * 
     * @param Student $student
     * @return int Minutes remaining (0 if expired)
     */
    public static function getRemainingMinutes(Student $student): int
    {
        if (!$student->barcode_token_expires_at) {
            return 0;
        }
        
        $remaining = now()->diffInMinutes($student->barcode_token_expires_at, false);
        return max(0, $remaining);
    }
}
