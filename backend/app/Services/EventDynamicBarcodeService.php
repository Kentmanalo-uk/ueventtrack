<?php

namespace App\Services;

use App\Models\Event;
use Carbon\Carbon;
use Illuminate\Support\Str;

class EventDynamicBarcodeService
{
    /**
     * Generate a time-limited dynamic barcode for an event
     * This barcode identifies the event and changes periodically
     * 
     * @param Event $event
     * @param int $expiryMinutes
     * @return string
     */
    public static function generateEventBarcode(Event $event, int $expiryMinutes = 15): string
    {
        // Generate a short numeric token that's easy to scan
        // Format: {EVENT_ID}{TIMESTAMP_LAST_6}{RANDOM_4_DIGITS}
        $timestamp = now()->timestamp;
        $timestampShort = substr($timestamp, -6); // Last 6 digits of timestamp
        $randomDigits = str_pad(rand(1000, 9999), 4, '0', STR_PAD_LEFT); // 4 random digits
        
        // Create short numeric token (11-13 digits total)
        $numericToken = "{$event->id}{$timestampShort}{$randomDigits}";
        
        // Create signature for validation (store separately)
        $signature = substr(hash_hmac('sha256', $numericToken, config('app.key')), 0, 8);
        
        // Final token is just the numeric part (scannable)
        $token = $numericToken;
        
        // Store both token and signature in database
        $event->update([
            'dynamic_barcode_token' => $token,
            'barcode_signature' => $signature, // Store signature separately
            'dynamic_barcode_expires_at' => now()->addMinutes($expiryMinutes),
            'barcode_refresh_minutes' => $expiryMinutes,
        ]);
        
        \Log::info('Dynamic event barcode generated', [
            'event_id' => $event->id,
            'event_name' => $event->event_name,
            'token' => $token,
            'token_length' => strlen($token),
            'expires_at' => $event->dynamic_barcode_expires_at,
            'expires_in_minutes' => $expiryMinutes,
        ]);
        
        return $token;
    }
    
    public static function validateEventBarcode(string $token): ?array
    {
        try {
            // New format: numeric token (e.g., "371234565678")
            // Format: {EVENT_ID}{TIMESTAMP_6}{RANDOM_4}
            
            if (!is_numeric($token) || strlen($token) < 11) {
                \Log::warning('Event barcode validation failed: Invalid format', [
                    'token' => $token,
                    'token_length' => strlen($token)
                ]);
                return null;
            }
            
            // Try to find event with this token
            $event = Event::where('dynamic_barcode_token', $token)->first();
            
            if (!$event) {
                \Log::warning('Event barcode validation failed: Token not found in database', [
                    'token' => $token
                ]);
                return null;
            }
            
            $eventId = $event->id;
            
            // Check expiry
            if (!$event->dynamic_barcode_expires_at || now()->gt($event->dynamic_barcode_expires_at)) {
                \Log::warning('Event barcode validation failed: Token expired', [
                    'event_id' => $eventId,
                    'event_name' => $event->event_name,
                    'expired_at' => $event->dynamic_barcode_expires_at,
                ]);
                
                // Auto-refresh expired token
                static::generateEventBarcode($event, $event->barcode_refresh_minutes);
                
                return [
                    'event_id' => $eventId,
                    'valid' => false,
                    'reason' => 'TOKEN_EXPIRED',
                    'message' => 'Event barcode has expired and been refreshed. Please scan the new barcode.',
                    'new_token' => $event->fresh()->dynamic_barcode_token,
                ];
            }
            
            // Increment scan count and auto-refresh barcode after successful scan
            $currentScanCount = $event->barcode_scan_count + 1;
            
            // Generate new barcode token
            $newToken = static::generateEventBarcode($event, $event->barcode_refresh_minutes ?? 15);
            
            // Update scan count along with the new token (single update)
            $event->update([
                'barcode_scan_count' => $currentScanCount,
            ]);
            
            // Refresh event model to ensure we have latest data
            $event = $event->fresh();
            
            \Log::info('Event barcode validated and refreshed after scan', [
                'event_id' => $eventId,
                'event_name' => $event->event_name,
                'scan_count' => $event->barcode_scan_count,
                'old_token' => $token,
                'new_token' => $newToken,
            ]);
            
            return [
                'event_id' => $eventId,
                'valid' => true,
                'event' => $event,
                'barcode_refreshed' => true,
                'message' => 'Check-in successful. Event barcode has been refreshed.',
            ];
            
        } catch (\Exception $e) {
            \Log::error('Event barcode validation error', [
                'error' => $e->getMessage(),
                'token' => $token
            ]);
            return null;
        }
    }
    
    /**
     * Check if event's barcode is still valid
     * 
     * @param Event $event
     * @return bool
     */
    public static function isBarcodeValid(Event $event): bool
    {
        return $event->dynamic_barcode_token 
            && $event->dynamic_barcode_expires_at 
            && now()->lt($event->dynamic_barcode_expires_at);
    }
    
    /**
     * Get remaining time for barcode validity
     * 
     * @param Event $event
     * @return int Minutes remaining (0 if expired)
     */
    public static function getRemainingMinutes(Event $event): int
    {
        if (!$event->dynamic_barcode_expires_at) {
            return 0;
        }
        
        $remaining = now()->diffInMinutes($event->dynamic_barcode_expires_at, false);
        return max(0, (int) $remaining);
    }
    
    /**
     * Auto-refresh barcode if needed
     * 
     * @param Event $event
     * @return string|null New token if refreshed, null if still valid
     */
    public static function refreshIfNeeded(Event $event): ?string
    {
        if (!static::isBarcodeValid($event)) {
            return static::generateEventBarcode($event, $event->barcode_refresh_minutes ?? 15);
        }
        
        return null;
    }
}
