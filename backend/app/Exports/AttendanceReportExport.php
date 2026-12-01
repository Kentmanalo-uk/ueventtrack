<?php

namespace App\Exports;

use App\Models\Event;
use App\Models\Student;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;

class AttendanceReportExport implements WithMultipleSheets
{
    protected $event;

    public function __construct(Event $event)
    {
        $this->event = $event->load(['attendances.student']);
    }

    public function sheets(): array
    {
        return [
            new AttendanceSheet($this->event),
            new SummarySheet($this->event),
        ];
    }
}

class AttendanceSheet implements FromCollection, WithHeadings, WithMapping, WithStyles, WithTitle
{
    protected $event;
    protected $attendances;
    protected $rowIndex = 1;

    public function __construct(Event $event)
    {
        $this->event = $event->load(['attendances.student']);
        $this->attendances = $event->attendances->keyBy('student_id');
    }

    public function collection()
    {
        // Get all active students
        $students = Student::active()->get();

        // Add attendance status for each student
        return $students->map(function ($student) {
            $attendance = $this->attendances->get($student->id);
            
            return (object)[
                'student' => $student,
                'attendance' => $attendance,
                'status' => $attendance ? $attendance->status : 'absent',
                'check_in_time' => $attendance ? $attendance->checked_in_at : null,
                'method' => $attendance ? $attendance->checkin_method : null,
            ];
        });
    }

    public function headings(): array
    {
        return [
            'No.',
            'Student ID',
            'Last Name',
            'First Name',
            'Middle Name',
            'Course',
            'Year Level',
            'Section',
            'Email',
            'Contact Number',
            'Status',
            'Check-in Time',
            'Check-in Date',
            'Verification Method',
            'Time In',
            'Late Duration (mins)',
            'Event Name',
            'Event Date',
            'Event Venue',
            'Remarks',
        ];
    }

    public function map($row): array
    {
        static $counter = 0;
        $counter++;
        $this->rowIndex++;
        
        // Calculate late duration if applicable
        $lateDuration = '-';
        if ($row->attendance && $row->status === 'late') {
            $checkInTime = \Carbon\Carbon::parse($row->check_in_time);
            $eventStartTime = \Carbon\Carbon::parse($this->event->event_date . ' ' . $this->event->start_time);
            $lateDuration = $checkInTime->diffInMinutes($eventStartTime);
        }
        
        // Format check-in time
        $checkInTimeFormatted = $row->check_in_time 
            ? \Carbon\Carbon::parse($row->check_in_time)->format('h:i A') 
            : '-';
        
        // Format check-in date
        $checkInDateFormatted = $row->check_in_time 
            ? \Carbon\Carbon::parse($row->check_in_time)->format('M d, Y') 
            : '-';
        
        // Remarks based on status
        $remarks = '';
        if ($row->status === 'present') {
            $remarks = 'On Time';
        } elseif ($row->status === 'late') {
            $remarks = "Late by {$lateDuration} minutes";
        } elseif ($row->status === 'absent') {
            $remarks = 'Did not attend';
        }
        
        return [
            $counter,
            $row->student->student_id,
            $row->student->last_name,
            $row->student->first_name,
            $row->student->middle_name ?? '-',
            $row->student->course ?? '-',
            $row->student->year_level ?? '-',
            $row->student->section ?? '-',
            $row->student->email ?? '-',
            $row->student->contact_number ?? '-',
            strtoupper($row->status),
            $checkInTimeFormatted,
            $checkInDateFormatted,
            $row->method ? ucfirst(str_replace('_', ' ', $row->method)) : '-',
            $row->check_in_time ? \Carbon\Carbon::parse($row->check_in_time)->format('Y-m-d H:i:s') : '-',
            $lateDuration,
            $this->event->event_name,
            \Carbon\Carbon::parse($this->event->event_date)->format('M d, Y'),
            $this->event->venue ?? '-',
            $remarks,
        ];
    }

    public function styles(Worksheet $sheet)
    {
        // Style header row
        $sheet->getStyle('A1:T1')->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF'],
                'size' => 11,
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '10b981'],
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                ],
            ],
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
            ],
        ]);

        // Auto-size columns
        foreach (range('A', 'T') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        // Color code status cells (Column K)
        $rowCount = $this->rowIndex;
        for ($i = 2; $i <= $rowCount; $i++) {
            $status = $sheet->getCell("K{$i}")->getValue();
            
            if ($status === 'PRESENT') {
                $sheet->getStyle("K{$i}")->applyFromArray([
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => 'd1fae5'],
                    ],
                    'font' => [
                        'color' => ['rgb' => '065f46'],
                        'bold' => true,
                    ],
                ]);
            } elseif ($status === 'LATE') {
                $sheet->getStyle("K{$i}")->applyFromArray([
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => 'fed7aa'],
                    ],
                    'font' => [
                        'color' => ['rgb' => '92400e'],
                        'bold' => true,
                    ],
                ]);
            } elseif ($status === 'ABSENT') {
                $sheet->getStyle("K{$i}")->applyFromArray([
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => 'fee2e2'],
                    ],
                    'font' => [
                        'color' => ['rgb' => '991b1b'],
                        'bold' => true,
                    ],
                ]);
            }
            
            // Add borders to all cells
            $sheet->getStyle("A{$i}:T{$i}")->applyFromArray([
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => 'e5e7eb'],
                    ],
                ],
            ]);
        }

        // Set row height for better readability
        $sheet->getDefaultRowDimension()->setRowHeight(20);
        $sheet->getRowDimension(1)->setRowHeight(25);

        // Freeze first row
        $sheet->freezePane('A2');

        return [];
    }

    public function title(): string
    {
        return 'Attendance List';
    }
}

// Summary Sheet Class
class SummarySheet implements FromCollection, WithHeadings, WithStyles, WithTitle
{
    protected $event;

    public function __construct(Event $event)
    {
        $this->event = $event->load(['attendances.student']);
    }

    public function collection()
    {
        $students = Student::active()->get();
        $attendances = $this->event->attendances->keyBy('student_id');
        
        $presentCount = 0;
        $lateCount = 0;
        $absentCount = 0;
        $barcodeCount = 0;
        $faceCount = 0;
        $manualCount = 0;
        
        foreach ($students as $student) {
            $attendance = $attendances->get($student->id);
            
            if ($attendance) {
                if ($attendance->status === 'present') $presentCount++;
                if ($attendance->status === 'late') $lateCount++;
                
                if ($attendance->checkin_method === 'barcode') $barcodeCount++;
                elseif ($attendance->checkin_method === 'face_recognition') $faceCount++;
                elseif ($attendance->checkin_method === 'manual') $manualCount++;
            } else {
                $absentCount++;
            }
        }
        
        $totalStudents = $students->count();
        $attendedCount = $presentCount + $lateCount;
        $attendanceRate = $totalStudents > 0 ? round(($attendedCount / $totalStudents) * 100, 2) : 0;
        
        return collect([
            ['', ''],
            ['EVENT INFORMATION', ''],
            ['Event Name', $this->event->event_name],
            ['Event Date', \Carbon\Carbon::parse($this->event->event_date)->format('F d, Y')],
            ['Start Time', \Carbon\Carbon::parse($this->event->start_time)->format('h:i A')],
            ['End Time', \Carbon\Carbon::parse($this->event->end_time)->format('h:i A')],
            ['Venue', $this->event->venue ?? 'Not specified'],
            ['Status', strtoupper($this->event->status)],
            ['', ''],
            ['ATTENDANCE SUMMARY', ''],
            ['Total Registered Students', $totalStudents],
            ['Total Attended', $attendedCount],
            ['Present (On Time)', $presentCount],
            ['Late', $lateCount],
            ['Absent', $absentCount],
            ['Attendance Rate', $attendanceRate . '%'],
            ['', ''],
            ['CHECK-IN METHOD BREAKDOWN', ''],
            ['Barcode Scan', $barcodeCount],
            ['Face Recognition', $faceCount],
            ['Manual Check-in', $manualCount],
            ['', ''],
            ['REPORT DETAILS', ''],
            ['Generated On', \Carbon\Carbon::now()->format('F d, Y h:i A')],
            ['Generated By', auth()->user()->name ?? 'System'],
            ['Academic Year', $this->event->academic_year ?? 'N/A'],
        ]);
    }

    public function headings(): array
    {
        return ['Category', 'Value'];
    }

    public function styles(Worksheet $sheet)
    {
        // Set column widths
        $sheet->getColumnDimension('A')->setWidth(30);
        $sheet->getColumnDimension('B')->setWidth(50);
        
        // Style headers (rows 2, 10, 18, 23)
        $headerRows = [2, 10, 18, 23];
        foreach ($headerRows as $row) {
            $sheet->getStyle("A{$row}:B{$row}")->applyFromArray([
                'font' => [
                    'bold' => true,
                    'size' => 12,
                    'color' => ['rgb' => 'FFFFFF'],
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '10b981'],
                ],
            ]);
        }
        
        // Style data rows
        $sheet->getStyle('A1:B27')->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => 'e5e7eb'],
                ],
            ],
        ]);
        
        // Bold labels in column A
        $sheet->getStyle('A:A')->getFont()->setBold(true);
        
        // Highlight attendance rate
        $sheet->getStyle('A16:B16')->applyFromArray([
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'dbeafe'],
            ],
            'font' => [
                'bold' => true,
                'size' => 11,
            ],
        ]);
        
        return [];
    }

    public function title(): string
    {
        return 'Summary';
    }
}

