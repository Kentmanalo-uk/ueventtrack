# U-EventTrack Fines System Documentation

## 📋 Overview

The fines system automatically calculates and tracks monetary penalties for student attendance violations, including late arrivals, early departures, and absences from events.

## 💰 Fine Structure

### Standard Events (Simple Check-In/Out)

| Violation Type | Amount | Description |
|----------------|--------|-------------|
| **Complete Absence** | ₱100.00 | Student did not attend the event at all |
| **Late Check-In** | ₱50.00 | Student arrived after the grace period |

### Whole-Day Events (4 Checkpoints)

| Violation Type | Amount | Description |
|----------------|--------|-------------|
| **Entire Day Absence** | ₱100.00 | Missed all 4 checkpoints (morning in/out, afternoon in/out) |
| **Entire Morning** | ₱50.00 | Missed both morning check-in and check-out |
| **Entire Afternoon** | ₱50.00 | Missed both afternoon check-in and check-out |
| **Single Checkpoint** | ₱25.00 | Missed one specific checkpoint |

### Checkpoint Breakdown

For whole-day events, fines are calculated per missed checkpoint:

1. **Morning Check-In** (₱25)
2. **Morning Check-Out** (₱25)
3. **Afternoon Check-In** (₱25)
4. **Afternoon Check-Out** (₱25)

**Smart Calculation**: The system groups missed checkpoints:
- If you miss both morning checkpoints → ₱50 (not ₱25 × 2)
- If you miss all 4 checkpoints → ₱100 (not ₱25 × 4 or ₱50 × 2)

## 🔧 System Components

### 1. Database Model: `Fine`

**Location**: `backend/app/Models/Fine.php`

**Fields**:
- `student_id` - Student who received the fine
- `event_id` - Event the fine is for
- `period` - Which checkpoint/period was missed
- `violation_type` - Type of violation (absent, late, incomplete)
- `amount` - Fine amount in PHP
- `payment_status` - unpaid, paid, or waived
- `paid_at` - Timestamp when fine was paid
- `waived_by` - Admin/officer who waived the fine
- `waiver_reason` - Reason for waiving
- `notes` - Additional notes

**Relationships**:
- `student()` - Belongs to Student
- `event()` - Belongs to Event
- `waivedBy()` - Belongs to User (admin/officer)

**Scopes**:
- `unpaid()` - Get only unpaid fines
- `paid()` - Get only paid fines
- `waived()` - Get only waived fines

### 2. Fine Calculation Service

**Location**: `backend/app/Services/FineCalculationService.php`

**Key Methods**:

#### `calculateFinesForAttendance(Attendance $attendance)`
Calculates and creates fines for a single attendance record based on missed checkpoints.

```php
// Automatically creates appropriate fines
FineCalculationService::calculateFinesForAttendance($attendance);
```

#### `getTotalFinesForStudent(int $studentId, string $status = null)`
Calculates total fine amount for a student.

```php
// Get total unpaid fines
$totalUnpaid = FineCalculationService::getTotalFinesForStudent($studentId, 'unpaid');

// Get all fines (paid, unpaid, waived)
$totalAll = FineCalculationService::getTotalFinesForStudent($studentId);
```

#### `markAsPaid(Fine $fine)`
Marks a fine as paid with current timestamp.

```php
FineCalculationService::markAsPaid($fine);
```

#### `waiveFine(Fine $fine, int $waivedBy, string $reason)`
Waives a fine with reason and admin/officer who waived it.

```php
FineCalculationService::waiveFine($fine, $userId, 'Medical emergency with proof');
```

### 3. Artisan Command: Calculate Fines

**Location**: `backend/app/Console/Commands/CalculateFines.php`

**Usage**:

```bash
# Calculate fines for all completed events
php artisan fines:calculate

# Calculate fines for specific event only
php artisan fines:calculate --event_id=5
```

**What it does**:
1. Gets all completed events (or specific event if provided)
2. Gets all active students
3. For each student-event combination:
   - Checks if student has attendance record
   - Checks if fine already exists (prevents duplicates)
   - Creates appropriate fine based on attendance status

**Example Output**:
```
Calculating fines...
Processing event: Annual General Assembly
  → Created fine for Juan Dela Cruz (Absent) - ₱100
  → Created fine for Maria Santos (Late) - ₱50
Processing event: Leadership Summit
  → Created fine for Pedro Rodriguez (Absent) - ₱100
✓ Completed! Created 3 fine(s).
```

### 4. Fine Controller

**Location**: `backend/app/Http/Controllers/FineController.php`

**API Endpoints**:

#### GET `/api/fines` - Get all fines (Admin/Officer)
**Query Parameters**:
- `status` - Filter by payment_status (unpaid, paid, waived)
- `student_id` - Filter by student
- `event_id` - Filter by event

**Response**:
```json
{
  "data": [
    {
      "id": 1,
      "student_id": 123,
      "event_id": 5,
      "period": "whole_event",
      "violation_type": "absent",
      "amount": "100.00",
      "payment_status": "unpaid",
      "student": { ... },
      "event": { ... }
    }
  ],
  "meta": { "current_page": 1, "total": 50 }
}
```

#### GET `/api/student/fines` - Get student's own fines
**Response**:
```json
{
  "fines": {
    "data": [ ... ],
    "meta": { ... }
  },
  "total_unpaid": "250.00"
}
```

#### GET `/api/fines/statistics` - Get fine statistics
**Response**:
```json
{
  "total_unpaid": "5000.00",
  "total_paid": "3000.00",
  "total_waived": "500.00",
  "count_unpaid": 50,
  "count_paid": 30,
  "count_waived": 5
}
```

#### POST `/api/fines/{fine}/mark-paid` - Mark fine as paid
**Response**:
```json
{
  "message": "Fine marked as paid successfully",
  "fine": { ... }
}
```

#### POST `/api/fines/{fine}/waive` - Waive a fine
**Request Body**:
```json
{
  "reason": "Medical emergency with doctor's certificate"
}
```

**Response**:
```json
{
  "message": "Fine waived successfully",
  "fine": {
    "id": 1,
    "payment_status": "waived",
    "waived_by": 2,
    "waiver_reason": "Medical emergency with doctor's certificate",
    "waivedBy": {
      "id": 2,
      "name": "Admin User"
    }
  }
}
```

#### GET `/api/fines/report` - Get fines report
**Query Parameters**:
- `start_date` - Start date filter (YYYY-MM-DD)
- `end_date` - End date filter (YYYY-MM-DD)

**Response**:
```json
{
  "total_amount": "8500.00",
  "unpaid_amount": "5000.00",
  "paid_amount": "3000.00",
  "waived_amount": "500.00",
  "total_count": 85,
  "by_period": {
    "morning_in": 20,
    "morning_out": 15,
    "afternoon_in": 18,
    "afternoon_out": 12
  },
  "by_violation": {
    "absent": 40,
    "late": 30,
    "incomplete": 15
  },
  "fines": [ ... ]
}
```

## 🔄 Fine Calculation Workflow

### For Standard Events

```
Event Ends
    ↓
Admin runs: php artisan fines:calculate --event_id=X
    ↓
System checks each student:
    ├── No attendance record → Create ₱100 fine (Absent)
    ├── Attendance status = "late" → Create ₱50 fine (Late)
    └── Attendance status = "present" → No fine
```

### For Whole-Day Events

```
Event Ends
    ↓
Admin runs: php artisan fines:calculate --event_id=X
    ↓
System checks attendance record:
    ├── No record (no show) → Create ₱100 fine (Entire day absent)
    │
    ├── Missing all 4 checkpoints → Create ₱100 fine (Entire day)
    │
    ├── Missing morning in & out → Create ₱50 fine (Entire morning)
    │   └── If also missing afternoon → Additional ₱50 (Total: ₱100)
    │
    ├── Missing afternoon in & out → Create ₱50 fine (Entire afternoon)
    │   └── If also missing morning → Additional ₱50 (Total: ₱100)
    │
    └── Missing individual checkpoints → Create ₱25 fine per checkpoint
```

## 👨‍💼 Admin/Officer Workflow

### 1. Calculate Fines After Event

```bash
# After event is marked as "completed"
php artisan fines:calculate --event_id=5
```

### 2. Review Fines

```bash
# View fines via API
GET /api/fines?event_id=5&status=unpaid
```

### 3. Process Payments

When student pays:
```bash
POST /api/fines/123/mark-paid
```

### 4. Waive Fines (if needed)

For valid excuses:
```bash
POST /api/fines/123/waive
{
  "reason": "Medical emergency - hospital confinement"
}
```

### 5. Generate Reports

```bash
# Monthly report
GET /api/fines/report?start_date=2026-11-01&end_date=2026-11-30

# Semester report
GET /api/fines/report?start_date=2026-09-01&end_date=2027-01-31
```

## 👨‍🎓 Student Workflow

### 1. View Own Fines

Students can see their fines in the mobile app:
```bash
GET /api/student/fines
```

Shows:
- List of all fines (paid, unpaid, waived)
- Total unpaid amount
- Event details
- Payment status

### 2. Check Fine Balance

```bash
GET /api/student/fines
# Returns: { "total_unpaid": "150.00", "fines": [...] }
```

### 3. Pay Fines

Students pay fines to treasurer/designated officer in person. Officer then marks as paid in the system.

## 📊 Fine Payment Statuses

| Status | Description | Can Change To |
|--------|-------------|---------------|
| **unpaid** | Fine is active and unpaid | paid, waived |
| **paid** | Student has paid the fine | _(final)_ |
| **waived** | Fine was excused/forgiven | _(final)_ |

## ⚙️ Automation

### Scheduled Fine Calculation

Add to `app/Console/Kernel.php`:

```php
protected function schedule(Schedule $schedule)
{
    // Calculate fines daily at midnight for completed events
    $schedule->command('fines:calculate')
             ->daily()
             ->at('00:00');
}
```

### Auto-calculate on Event Completion

In `EventController@update`:

```php
if ($event->status === 'completed' && $event->wasChanged('status')) {
    // Auto-calculate fines when event is marked as completed
    Artisan::call('fines:calculate', ['--event_id' => $event->id]);
}
```

## 🛡️ Business Rules

### Fine Prevention

Fines are NOT created if:
1. ✅ Fine already exists for that student-event combination
2. ✅ Event status is not "completed"
3. ✅ Student is archived/inactive
4. ✅ Attendance status is "present" (for standard events)

### Fine Duplicates

The system prevents duplicate fines:
```php
$existingFine = Fine::where('event_id', $event->id)
    ->where('student_id', $student->id)
    ->first();

if ($existingFine) {
    continue; // Skip, fine already exists
}
```

### Payment Validation

- Once paid, fines cannot be unpaid
- Once waived, fines cannot be unwaived
- Payment timestamp is recorded
- Waiver requires admin/officer user and reason

## 📈 Reporting & Analytics

### Available Reports

1. **Financial Summary**
   - Total fines issued
   - Total collected (paid)
   - Total waived
   - Outstanding balance

2. **Student Reports**
   - Per-student fine history
   - Students with highest fines
   - Students with unpaid balances

3. **Event Reports**
   - Fines per event
   - Most common violations
   - Payment rates per event

4. **Period Reports**
   - Which periods have most violations
   - Morning vs afternoon attendance patterns

### Example Queries

```php
// Students with unpaid fines over ₱200
$students = Student::whereHas('fines', function($q) {
    $q->where('payment_status', 'unpaid');
})->with(['fines' => function($q) {
    $q->where('payment_status', 'unpaid');
}])->get()->filter(function($student) {
    return $student->fines->sum('amount') > 200;
});

// Most common violation period
$periodStats = Fine::selectRaw('period, COUNT(*) as count')
    ->groupBy('period')
    ->orderByDesc('count')
    ->get();

// Payment collection rate
$totalFines = Fine::sum('amount');
$totalPaid = Fine::paid()->sum('amount');
$collectionRate = ($totalPaid / $totalFines) * 100; // %
```

## 🔐 Permissions & Access Control

| Role | View Fines | Create Fines | Mark as Paid | Waive Fines |
|------|-----------|--------------|--------------|-------------|
| **Admin** | ✅ All | ✅ Via command | ✅ Yes | ✅ Yes |
| **Officer** | ✅ All | ✅ Via command | ✅ Yes | ✅ Yes |
| **Student** | ✅ Own only | ❌ No | ❌ No | ❌ No |

## 🧪 Testing

### Manual Test Scenarios

#### Test Case 1: Complete Absence
```bash
# 1. Create event and mark as completed
# 2. Student has NO attendance record
# 3. Run: php artisan fines:calculate --event_id=X
# Expected: ₱100 fine created for student
```

#### Test Case 2: Late Arrival
```bash
# 1. Student checks in late (after grace period)
# 2. Attendance status = "late"
# 3. Run: php artisan fines:calculate --event_id=X
# Expected: ₱50 fine created for student
```

#### Test Case 3: Whole-Day Event - Missed Morning
```bash
# 1. Student present for afternoon only
# 2. morning_check_in and morning_check_out are NULL
# 3. Run: php artisan fines:calculate --event_id=X
# Expected: ₱50 fine created (entire morning)
```

#### Test Case 4: Fine Waiver
```bash
# 1. Student has unpaid fine
# 2. Admin approves waiver with reason
# 3. POST /api/fines/X/waive with reason
# Expected: Fine status = "waived", waiver_reason saved
```

### Unit Test Example

```php
public function test_absent_student_receives_100_peso_fine()
{
    $event = Event::factory()->create(['status' => 'completed']);
    $student = Student::factory()->create();
    
    // Student has no attendance record (absent)
    
    Artisan::call('fines:calculate', ['--event_id' => $event->id]);
    
    $fine = Fine::where('student_id', $student->id)
                ->where('event_id', $event->id)
                ->first();
    
    $this->assertNotNull($fine);
    $this->assertEquals(100.00, $fine->amount);
    $this->assertEquals('absent', $fine->violation_type);
    $this->assertEquals('unpaid', $fine->payment_status);
}
```

## 📝 Notes & Best Practices

### When to Calculate Fines

✅ **DO** calculate fines:
- After event is completed
- After attendance records are finalized
- During end-of-day batch processing

❌ **DON'T** calculate fines:
- While event is ongoing
- Before attendance is taken
- Multiple times for same event (duplicates)

### Fine Accuracy

- Always verify event completion status
- Ensure attendance records are complete
- Check for existing fines before creating new ones
- Review automated fines before finalizing

### Student Communication

- Notify students of new fines
- Provide payment instructions
- Explain violation types clearly
- Offer appeal/waiver process

### Record Keeping

- Keep payment receipts
- Document waiver reasons
- Maintain audit trail
- Generate monthly reports

## 🚀 Future Enhancements

Potential improvements to consider:

1. **Email Notifications**
   - Notify students when fines are issued
   - Remind students of unpaid fines
   - Confirm payment receipts

2. **Online Payment Integration**
   - GCash/PayMaya integration
   - Payment gateway
   - Automatic payment confirmation

3. **Graduated Fine System**
   - First offense: ₱50
   - Second offense: ₱75
   - Third offense: ₱100

4. **Grace Period Configuration**
   - Admin-configurable grace period
   - Different grace periods per event type

5. **Student Warnings**
   - Issue warnings before fines
   - Track warning count
   - Escalation policy

6. **Bulk Operations**
   - Mark multiple fines as paid
   - Waive multiple fines at once
   - Export fine reports

## 📞 Support

For questions or issues with the fines system:
- Check this documentation first
- Review the code comments in service classes
- Test in development environment
- Contact system administrator

---

**Last Updated**: January 2025  
**Version**: 1.0  
**Maintained by**: U-EventTrack Development Team
