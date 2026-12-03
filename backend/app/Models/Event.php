<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Event extends Model
{
    use HasFactory;

    protected $fillable = [
        'event_name',
        'description',
        'event_date',
        'start_time',
        'end_time',
        'event_type',
        'check_in_start',
        'check_in_end',
        'check_out_start',
        'check_out_end',
        'venue',
        'venue_lat',
        'venue_lng',
        'venue_radius',
        'status',
        'created_by',
        'academic_year_id',
        // Session support
        'has_sessions',
        'morning_start',
        'morning_end',
        'morning_check_in_start',
        'morning_check_in_end',
        'morning_check_out_start',
        'morning_check_out_end',
        'afternoon_start',
        'afternoon_end',
        'afternoon_check_in_start',
        'afternoon_check_in_end',
        'afternoon_check_out_start',
        'afternoon_check_out_end',
        // Dynamic barcode
        'dynamic_barcode_token',
        'dynamic_barcode_expires_at',
        'barcode_refresh_minutes',
        'barcode_scan_count',
    ];

    protected function casts(): array
    {
        return [
            'event_date' => 'date',
            'venue_lat' => 'double',
            'venue_lng' => 'double',
            'venue_radius' => 'integer',
            'has_sessions' => 'boolean',
            'dynamic_barcode_expires_at' => 'datetime',
        ];
    }

    public function organizer()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function attendances()
    {
        return $this->hasMany(Attendance::class, 'event_id');
    }

    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class);
    }
}
