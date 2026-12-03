# Attendance Status Flow Documentation

## Overview
The system properly tracks and displays **Late**, **Present**, and **Absent** student data throughout the attendance reports.

## Status Determination

### 1. Check-In Process (AttendanceController.php)
When a student checks in:

```php
// Compare check-in time with event start time
$eventStart = Carbon::parse($event->event_date . ' ' . $event->start_time);
$status = $now->gt($eventStart) ? 'late' : 'present';
```

**Logic:**
- If check-in time **> event start time** → Status = **'late'**
- If check-in time **≤ event start time** → Status = **'present'**
- If student never checks in → Status = **'absent'** (determined in report)

### 2. Status Storage
Status is saved in the `attendances` table:
```sql
CREATE TABLE attendances (
    ...
    status ENUM('present', 'late', 'absent') DEFAULT 'present',
    check_in_time TIMESTAMP,
    ...
);
```

### 3. Fine Generation for Late
When status = 'late', automatic fine is created:
```php
if ($status === 'late') {
    Fine::create([
        'student_id' => $student->id,
        'event_id' => $event->id,
        'amount' => 50.00, // ₱50 fine
        'violation_type' => 'late',
        'description' => 'Late attendance fine for ' . $event->event_name,
    ]);
}
```

## Attendance Reports Flow

### Backend (AttendanceReportController.php)

#### Event-Specific Report
```php
public function getEventAttendanceReport($eventId)
{
    // Get all active students
    $allStudents = Student::active()->get();
    
    // Get attendances for this event
    $attendances = Attendance::where('event_id', $eventId)->get();
    
    // Map students to their status
    foreach ($allStudents as $student) {
        if (has attendance) {
            $status = $attendance->status; // 'present' or 'late'
        } else {
            $status = 'absent'; // No attendance record
        }
    }
    
    // Calculate summary
    $summary = [
        'present' => count where status='present',
        'late' => count where status='late',
        'absent' => count where status='absent',
    ];
}
```

#### Overall Report
```php
public function getOverallAttendanceReport($period)
{
    // For each event:
    foreach ($events as $event) {
        $presentCount = attendances->where('status', 'present')->count();
        $lateCount = attendances->where('status', 'late')->count();
        $absentCount = totalStudents - attendedStudents->count();
        
        // Per-event stats
        return [
            'present' => $presentCount,
            'late' => $lateCount,
            'absent' => $absentCount,
            'attendance_rate' => percentage,
        ];
    }
}
```

### Frontend (AttendanceReportPage.jsx)

#### Summary Cards Display
```jsx
<div className="grid grid-cols-4 gap-4">
  {/* Present Card - Green */}
  <div className="bg-green-100">
    <p>{reportData.summary.present}</p>
    <p>Present</p>
  </div>
  
  {/* Late Card - Yellow */}
  <div className="bg-yellow-100">
    <p>{reportData.summary.late}</p>
    <p>Late</p>
  </div>
  
  {/* Absent Card - Red */}
  <div className="bg-red-100">
    <p>{reportData.summary.absent}</p>
    <p>Absent</p>
  </div>
  
  {/* Attendance Rate */}
  <div>
    <p>{reportData.summary.attendance_rate}%</p>
    <p>Attendance Rate</p>
  </div>
</div>
```

#### Status Badges in Table
```jsx
// Color coding for each status
const STATUS_COLORS = {
  present: 'bg-green-100 text-green-700',
  late: 'bg-yellow-100 text-yellow-700',
  absent: 'bg-red-100 text-red-700',
};

// Icons for each status
const STATUS_ICONS = {
  present: CheckCircle,  // ✓
  late: Clock,           // 🕐
  absent: XCircle,       // ✗
};

// In table row
<span className={STATUS_COLORS[item.status]}>
  {STATUS_ICONS[item.status]()}
  {item.status}
</span>
```

#### Filters
```jsx
<select value={filterStatus} onChange={...}>
  <option value="all">All Status</option>
  <option value="present">Present</option>
  <option value="late">Late</option>
  <option value="absent">Absent</option>
</select>
```

## Data Flow Diagram

```
Student Check-In
      ↓
Compare check-in time vs event start time
      ↓
      ├─→ Before start time → Status: 'present'
      └─→ After start time  → Status: 'late' + ₱50 fine
      ↓
Save to attendances table
      ↓
Attendance Report Query
      ↓
      ├─→ Has attendance record → Use stored status ('present'/'late')
      └─→ No attendance record  → Status: 'absent'
      ↓
Display in Report
      ↓
      ├─→ Summary Cards (totals for each status)
      ├─→ Table with status badges
      └─→ Filter by status
```

## Example Scenarios

### Scenario 1: On-Time Student
- **Event Start**: 8:00 AM
- **Check-In**: 7:55 AM
- **Status**: Present ✓
- **Fine**: None
- **Report Shows**: Green badge "Present"

### Scenario 2: Late Student
- **Event Start**: 8:00 AM
- **Check-In**: 8:30 AM
- **Status**: Late 🕐
- **Fine**: ₱50.00 automatically created
- **Report Shows**: Yellow badge "Late"
- **Fines Page Shows**: ₱50 unpaid fine

### Scenario 3: Absent Student
- **Event Start**: 8:00 AM
- **Check-In**: Never
- **Status**: Absent ✗
- **Fine**: None (only late students get fines)
- **Report Shows**: Red badge "Absent"

## CSV Export

Downloaded CSV includes all statuses:
```csv
Student ID,Last Name,First Name,Course,Year Level,Status,Check In Time
2021-00001,Dela Cruz,Juan,BSIT,3,present,2026-12-03 07:55:00
2021-00002,Santos,Maria,BSIT,3,late,2026-12-03 08:30:00
2021-00003,Reyes,Jose,BSCPE,2,absent,
```

## API Endpoints

### Get Event Attendance Report
```
GET /api/attendance-reports/event/{eventId}

Response:
{
  "summary": {
    "total_students": 100,
    "present": 70,
    "late": 20,
    "absent": 10,
    "attendance_rate": 90.00
  },
  "attendances": [
    {
      "student_id": "2021-00001",
      "status": "present",
      ...
    },
    {
      "student_id": "2021-00002",
      "status": "late",
      ...
    }
  ]
}
```

### Get Overall Attendance Report
```
GET /api/attendance-reports/overall?period=monthly

Response:
{
  "summary": {
    "total_present": 450,
    "total_late": 120,
    "total_absent": 80,
    "overall_attendance_rate": 87.69
  },
  "events": [
    {
      "event_name": "USG Assembly",
      "present": 70,
      "late": 20,
      "absent": 10,
      "attendance_rate": 90.00
    }
  ]
}
```

## Features

✅ **Status Classification**
- Automatic status determination (present/late/absent)
- Stored in database for consistency
- Color-coded display

✅ **Summary Statistics**
- Separate counts for each status
- Percentage calculations
- Overall attendance rate

✅ **Filtering**
- Filter by status (all/present/late/absent)
- Filter by course, year level
- Search by student name/ID

✅ **Visual Indicators**
- Green for Present
- Yellow for Late
- Red for Absent
- Icons for quick recognition

✅ **Fine Integration**
- Late students automatically get ₱50 fine
- Fine appears on Fines Management page
- Linked to specific event

✅ **Export**
- CSV download with all statuses
- Includes check-in times
- Event-specific or overall reports

## Verification

To verify the system is working:

1. **Create a past event** with start time 1 hour ago
2. **Check in a student** now (will be marked late)
3. **Go to Attendance Reports** → Select the event
4. **Verify**:
   - Student shows "Late" status (yellow badge)
   - Summary shows 1 Late, 0 Present
   - Fine appears on Fines page (₱50)
5. **Filter** by "Late" status
6. **Export CSV** and verify status column

---

**Status**: Fully Implemented ✅
**Last Updated**: December 3, 2026
**Components**: AttendanceController, AttendanceReportController, AttendanceReportPage, FinesPage
