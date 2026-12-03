<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Attendance extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id',
        'event_id',
        'check_in_time',
        'check_out_time',
        'last_seen_at',
        'presence_checks',
        'absence_warnings',
        'left_early',
        'left_at',
        'attendance_duration_minutes',
        'required_duration_minutes',
        'attendance_percentage',
        'verification_method',
        'location_lat',
        'location_lng',
        'location_verified',
        'status',
        // Session support
        'session',
        'morning_check_in',
        'morning_check_out',
        'afternoon_check_in',
        'afternoon_check_out',
        'morning_status',
        'afternoon_status',
        // Security tracking
        'ip_address',
        'user_agent',
    ];

    protected function casts(): array
    {
        return [
            'check_in_time' => 'datetime',
            'check_out_time' => 'datetime',
            'last_seen_at' => 'datetime',
            'left_at' => 'datetime',
            'left_early' => 'boolean',
            'attendance_duration_minutes' => 'decimal:2',
            'required_duration_minutes' => 'decimal:2',
            'attendance_percentage' => 'decimal:2',
            'location_lat' => 'double',
            'location_lng' => 'double',
            'location_verified' => 'boolean',
            // Session casts
            'morning_check_in' => 'datetime',
            'morning_check_out' => 'datetime',
            'afternoon_check_in' => 'datetime',
            'afternoon_check_out' => 'datetime',
        ];
    }

    public function student()
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function event()
    {
        return $this->belongsTo(Event::class, 'event_id');
    }

    public function presenceChecks()
    {
        return $this->hasMany(PresenceCheck::class);
    }

    /**
     * Record a presence check for this attendance
     */
    public function recordPresenceCheck(string $method = 'auto', string $status = 'present', ?array $location = null): PresenceCheck
    {
        $check = PresenceCheck::create([
            'attendance_id' => $this->id,
            'student_id' => $this->student_id,
            'event_id' => $this->event_id,
            'checked_at' => now(),
            'verification_method' => $method,
            'status' => $status,
            'location_lat' => $location['lat'] ?? null,
            'location_lng' => $location['lng'] ?? null,
            'location_verified' => $location['verified'] ?? false,
        ]);

        // Update attendance record
        $this->increment('presence_checks');
        $this->update(['last_seen_at' => now()]);

        if ($status === 'absent' || $status === 'warning') {
            $this->increment('absence_warnings');
        }

        return $check;
    }

    /**
     * Calculate attendance duration and percentage
     */
    public function calculateAttendanceMetrics(): void
    {
        $event = $this->event;
        
        // Calculate required duration (event start to end time)
        $eventStart = \Carbon\Carbon::parse($event->event_date->format('Y-m-d') . ' ' . $event->start_time);
        $eventEnd = \Carbon\Carbon::parse($event->event_date->format('Y-m-d') . ' ' . $event->end_time);
        $requiredMinutes = $eventStart->diffInMinutes($eventEnd);

        // Calculate actual attendance duration
        $checkInTime = $this->check_in_time;
        $checkOutTime = $this->check_out_time ?? $this->last_seen_at ?? now();
        
        // Student can only count time from check-in to check-out or last seen
        $attendedMinutes = $checkInTime->diffInMinutes($checkOutTime);
        
        // Calculate percentage (but cap at 100%)
        $percentage = $requiredMinutes > 0 ? min(100, ($attendedMinutes / $requiredMinutes) * 100) : 0;

        $this->update([
            'attendance_duration_minutes' => $attendedMinutes,
            'required_duration_minutes' => $requiredMinutes,
            'attendance_percentage' => round($percentage, 2),
        ]);
    }

    /**
     * Mark student as left early
     */
    public function markLeftEarly(): void
    {
        $this->update([
            'left_early' => true,
            'left_at' => now(),
        ]);

        $this->calculateAttendanceMetrics();
    }
}
