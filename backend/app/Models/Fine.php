<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Fine extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id',
        'event_id',
        'academic_year_id',
        'semester',
        'period',
        'violation_type',
        'amount',
        'original_amount',
        'discount_amount',
        'discount_percentage',
        'discount_reason',
        'discount_approved_by',
        'discount_applied_at',
        'payment_status',
        'paid_at',
        'waived_by',
        'waiver_reason',
        'notes',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'original_amount' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'discount_percentage' => 'decimal:2',
            'paid_at' => 'datetime',
            'discount_applied_at' => 'datetime',
        ];
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function event()
    {
        return $this->belongsTo(Event::class);
    }

    public function waivedBy()
    {
        return $this->belongsTo(User::class, 'waived_by');
    }

    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function discountApprovedBy()
    {
        return $this->belongsTo(User::class, 'discount_approved_by');
    }

    public function scopeUnpaid($query)
    {
        return $query->where('payment_status', 'unpaid');
    }

    public function scopePaid($query)
    {
        return $query->where('payment_status', 'paid');
    }

    public function scopeWaived($query)
    {
        return $query->where('payment_status', 'waived');
    }

    public function scopeBySemester($query, string $semester)
    {
        return $query->where('semester', $semester);
    }

    public function scopeByAcademicYear($query, int $academicYearId)
    {
        return $query->where('academic_year_id', $academicYearId);
    }

    public function scopeWithDiscount($query)
    {
        return $query->where('discount_amount', '>', 0);
    }

    public function hasDiscount(): bool
    {
        return $this->discount_amount > 0;
    }

    public function getFinalAmount(): float
    {
        return (float) $this->amount;
    }

    public function getOriginalAmount(): float
    {
        return (float) ($this->original_amount ?? $this->amount);
    }

    public function getSavingsAmount(): float
    {
        return (float) ($this->discount_amount ?? 0);
    }

    public function applyDiscount(float $percentage, string $reason, int $approvedBy): void
    {
        if ($this->payment_status !== 'unpaid') {
            throw new \Exception('Cannot apply discount to paid/waived fine.');
        }

        if ($percentage < 0 || $percentage > 100) {
            throw new \Exception('Discount must be 0-100%.');
        }

        $this->original_amount = $this->original_amount ?? $this->amount;
        $this->discount_percentage = $percentage;
        $this->discount_amount = round(($this->original_amount * $percentage) / 100, 2);
        $this->amount = $this->original_amount - $this->discount_amount;
        $this->discount_reason = $reason;
        $this->discount_approved_by = $approvedBy;
        $this->discount_applied_at = now();
        $this->save();
    }

    public function removeDiscount(): void
    {
        if (!$this->hasDiscount()) {
            return;
        }

        $this->amount = $this->original_amount;
        $this->discount_amount = 0;
        $this->discount_percentage = 0;
        $this->discount_reason = null;
        $this->discount_approved_by = null;
        $this->discount_applied_at = null;
        $this->save();
    }
}
