<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\Fine;
use App\Models\Student;
use App\Models\Event;
use Illuminate\Database\Seeder;

class FineSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command->info('💰 Creating fines for late and absent students...');
        
        // Clear existing fines
        $this->command->info('🗑️  Clearing existing fines...');
        Fine::query()->delete();
        
        // Get admin user for waived_by
        $admin = \App\Models\User::where('role', 'admin')->first();
        
        if (!$admin) {
            $this->command->error('❌ No admin user found. Please run UserSeeder first.');
            return;
        }
        
        $events = Event::all();
        
        if ($events->count() === 0) {
            $this->command->error('❌ No events found. Please run EventSeeder first.');
            return;
        }

        $this->command->info('');
        
        $totalFines = 0;
        $totalAmount = 0;
        $totalPaid = 0;
        $totalUnpaid = 0;
        $totalWaived = 0;
        $paidAmount = 0;
        $unpaidAmount = 0;

        foreach ($events as $event) {
            $result = $this->createFinesForEvent($event, $admin);
            
            $totalFines += $result['total'];
            $totalAmount += $result['amount'];
            $totalPaid += $result['paid'];
            $totalUnpaid += $result['unpaid'];
            $totalWaived += $result['waived'];
            $paidAmount += $result['paid_amount'];
            $unpaidAmount += $result['unpaid_amount'];
        }

        $this->command->info('');
        $this->command->info('✅ All fines created successfully!');
        $this->command->info('');
        $this->command->info('💰 Overall Fine Summary:');
        $this->command->info("   • Total Fines: {$totalFines}");
        $this->command->info("   • Total Amount: ₱" . number_format($totalAmount, 2));
        $this->command->info('');
        $this->command->info('📊 Payment Status:');
        $this->command->info("   • Paid: {$totalPaid} (₱" . number_format($paidAmount, 2) . ")");
        $this->command->info("   • Unpaid: {$totalUnpaid} (₱" . number_format($unpaidAmount, 2) . ")");
        $this->command->info("   • Waived: {$totalWaived}");
    }

    private function createFinesForEvent($event, $admin): array
    {
        $this->command->info("💰 Event: {$event->event_name}");

        // Get all students
        $allStudents = Student::where('status', 'active')->get();
        
        // Filter by program if event is program-specific
        if ($event->program && $event->program !== 'All Programs') {
            $allStudents = $allStudents->filter(function($student) use ($event) {
                return strtolower($student->course) === strtolower($event->program);
            });
        }
        
        // Get late attendees
        $lateAttendances = Attendance::where('event_id', $event->id)
            ->where('status', 'late')
            ->with('student')
            ->get();
        
        // Get students who are absent (no attendance record)
        $attendedStudentIds = Attendance::where('event_id', $event->id)->pluck('student_id');
        $absentStudents = $allStudents->whereNotIn('id', $attendedStudentIds);

        $lateCount = 0;
        $absentCount = 0;
        $paidCount = 0;
        $unpaidCount = 0;
        $waivedCount = 0;
        $totalAmount = 0;
        $paidAmount = 0;
        $unpaidAmount = 0;

        // Create fines for LATE students
        foreach ($lateAttendances as $attendance) {
            // Late fine: ₱25.00
            $amount = 25.00;
            
            // 60% unpaid, 30% paid, 10% waived
            $rand = rand(1, 100);
            if ($rand <= 60) {
                $paymentStatus = 'unpaid';
                $paidAt = null;
                $unpaidCount++;
                $unpaidAmount += $amount;
            } elseif ($rand <= 90) {
                $paymentStatus = 'paid';
                $paidAt = now()->subDays(rand(0, 5));
                $paidCount++;
                $paidAmount += $amount;
            } else {
                $paymentStatus = 'waived';
                $paidAt = null;
                $waivedCount++;
            }

            Fine::create([
                'student_id' => $attendance->student_id,
                'event_id' => $event->id,
                'period' => 'afternoon_in', // Event starts at 2 PM
                'violation_type' => 'late',
                'amount' => $amount,
                'payment_status' => $paymentStatus,
                'paid_at' => $paidAt,
                'waived_by' => $paymentStatus === 'waived' ? $admin->id : null,
                'waiver_reason' => $paymentStatus === 'waived' ? 'Valid excuse provided' : null,
                'notes' => 'Fine for late arrival at ' . $attendance->check_in_time->format('h:i A'),
            ]);

            $lateCount++;
            $totalAmount += $amount;
        }

        // Create fines for ABSENT students (not all, just 50% of them)
        $absentStudentsWithFines = $absentStudents->random(min(ceil($absentStudents->count() * 0.5), $absentStudents->count()));
        
        foreach ($absentStudentsWithFines as $student) {
            // Absent fine: ₱50.00 (double the late fine)
            $amount = 50.00;
            
            // 70% unpaid, 20% paid, 10% waived
            $rand = rand(1, 100);
            if ($rand <= 70) {
                $paymentStatus = 'unpaid';
                $paidAt = null;
                $unpaidCount++;
                $unpaidAmount += $amount;
            } elseif ($rand <= 90) {
                $paymentStatus = 'paid';
                $paidAt = now()->subDays(rand(0, 5));
                $paidCount++;
                $paidAmount += $amount;
            } else {
                $paymentStatus = 'waived';
                $paidAt = null;
                $waivedCount++;
            }

            Fine::create([
                'student_id' => $student->id,
                'event_id' => $event->id,
                'period' => 'afternoon_in',
                'violation_type' => 'absent',
                'amount' => $amount,
                'payment_status' => $paymentStatus,
                'paid_at' => $paidAt,
                'waived_by' => $paymentStatus === 'waived' ? $admin->id : null,
                'waiver_reason' => $paymentStatus === 'waived' ? 'Medical certificate provided' : null,
                'notes' => 'Fine for absence without prior notice',
            ]);

            $absentCount++;
            $totalAmount += $amount;
        }

        $totalFines = $lateCount + $absentCount;
        
        if ($totalFines > 0) {
            $this->command->info("   • Late: {$lateCount} fines (₱" . number_format($lateCount * 25, 2) . ")");
            $this->command->info("   • Absent: {$absentCount} fines (₱" . number_format($absentCount * 50, 2) . ")");
            $this->command->info("   • Total: {$totalFines} fines (₱" . number_format($totalAmount, 2) . ")");
        } else {
            $this->command->info("   • No fines created (no late/absent students)");
        }

        return [
            'total' => $totalFines,
            'amount' => $totalAmount,
            'paid' => $paidCount,
            'unpaid' => $unpaidCount,
            'waived' => $waivedCount,
            'paid_amount' => $paidAmount,
            'unpaid_amount' => $unpaidAmount,
        ];
    }
}
