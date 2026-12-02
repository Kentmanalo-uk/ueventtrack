# U-EventTrack Continuous Presence Monitoring System

## 📋 Overview

The Continuous Presence Monitoring System ensures students remain present throughout the entire event duration, not just check-in once and leave. This prevents attendance fraud and maintains event integrity.

## 🎯 Key Features

### For Students
- ✅ **15-Minute Check Intervals** - Verify presence every 15 minutes
- ⚠️ **Warning System** - Get notified if you haven't checked in for 20 minutes
- ❌ **Absence Detection** - Marked absent after 30 minutes without presence verification
- 📊 **Attendance Percentage** - Track what % of the event you attended
- 🚪 **Early Departure Detection** - System detects if you left before event ended
- 📱 **Mobile Quick Check** - Easy presence verification via mobile app

### For Officers/Admins
- 📍 **Real-Time Dashboard** - Monitor all students during ongoing events
- 🔍 **Automated Monitoring** - System automatically checks student presence
- 📈 **Live Statistics** - See present/warning/absent counts in real-time
- 🎯 **Identify Missing Students** - List of students needing presence check
- 📊 **Final Metrics** - Calculate attendance duration and percentage when event ends
- 🔔 **Alert System** - Identify students with warnings or presumed absent

## 🔧 System Configuration

### Timing Thresholds

```php
// Can be configured in PresenceMonitoringService
CHECK_INTERVAL_MINUTES = 15;        // Students check presence every 15 min
WARNING_THRESHOLD_MINUTES = 20;     // Warning issued after 20 min
ABSENCE_THRESHOLD_MINUTES = 30;     // Marked absent after 30 min
MINIMUM_ATTENDANCE_PERCENTAGE = 75; // Required attendance %
```

## 📊 Database Structure

### presence_checks Table
Logs every presence verification:
- `attendance_id` - Links to attendance record
- `student_id` - Student who checked in
- `event_id` - Event they're attending
- `checked_at` - Timestamp of check
- `verification_method` - barcode, facial, manual, auto
- `status` - present, absent, warning
- `location_lat/lng` - GPS coordinates
- `location_verified` - Whether location is within venue

### attendances Table (Enhanced)
Added monitoring fields:
- `last_seen_at` - Last presence verification timestamp
- `presence_checks` - Total number of checks performed
- `absence_warnings` - Number of warnings received
- `left_early` - Boolean flag for early departure
- `left_at` - Timestamp when student left
- `attendance_duration_minutes` - Total time present
- `required_duration_minutes` - Full event duration
- `attendance_percentage` - % of event attended

## 🚀 Usage

### For Students (Mobile App)

#### 1. Check Your Current Status
```javascript
GET /api/presence/my-status
Authorization: Bearer {token}
```

**Response:**
```json
{
  "has_active_attendance": true,
  "attendance": { ... },
  "event": { ... },
  "status": {
    "status": "present",
    "message": "You are marked as present",
    "minutes_since_last_seen": 10,
    "last_seen_at": "2026-12-02 10:30:00",
    "presence_checks_count": 5,
    "warnings_count": 0,
    "next_check_in": "2026-12-02 10:45:00"
  }
}
```

**Status Values:**
- `present` - You're currently marked as present
- `check_needed` - Time to verify presence (15+ min since last check)
- `warning` - Warning! Check in soon (20+ min since last check)
- `absent` - You've been marked absent (30+ min since last check)

#### 2. Quick Presence Check
```javascript
POST /api/presence/quick-check
Authorization: Bearer {token}
Content-Type: application/json

{
  "event_id": 5,
  "verification_method": "barcode",
  "location_lat": 13.4567,
  "location_lng": 121.1234
}
```

**Response:**
```json
{
  "message": "✓ Presence verified! You are marked as present.",
  "check": { ... },
  "status": { ... },
  "next_check_time": "11:00 AM"
}
```

### For Officers/Admins

#### 1. Real-Time Monitoring Dashboard
```javascript
GET /api/presence/event/{event_id}/monitor
Authorization: Bearer {token}
```

**Response:**
```json
{
  "event": { ... },
  "summary": {
    "total_checked_in": 150,
    "present_now": 135,
    "warnings": 10,
    "absent": 5,
    "attendance_rate": 90.00
  },
  "recent_checks": [ ... ],
  "check_interval_minutes": 15,
  "warning_threshold_minutes": 20,
  "absence_threshold_minutes": 30
}
```

#### 2. Get Students Needing Check
```javascript
GET /api/presence/event/{event_id}/needing-check
Authorization: Bearer {token}
```

**Response:**
```json
{
  "event_id": 5,
  "event_name": "Annual General Assembly",
  "students_needing_check": [
    {
      "student_id": 123,
      "student": { ... },
      "minutes_since_seen": 18,
      "last_seen_at": "2026-12-02 10:12:00",
      "presence_checks": 4,
      "warnings": 0,
      "status": "check_needed"
    }
  ],
  "count": 15
}
```

#### 3. Manual Monitoring Check
```javascript
POST /api/presence/event/{event_id}/check-now
Authorization: Bearer {token}
```

**Response:**
```json
{
  "message": "Event monitoring completed",
  "results": {
    "total_checked_in": 150,
    "present": 135,
    "warnings": 10,
    "presumed_absent": 5,
    "students_needing_check": [ ... ],
    "students_with_warnings": [ ... ],
    "students_absent": [ ... ]
  }
}
```

#### 4. Finalize Event Attendances
Call this when event is marked as "completed":
```javascript
POST /api/presence/event/{event_id}/finalize
Authorization: Bearer {token}
```

**What it does:**
- Calculates final attendance duration for each student
- Marks students who left early
- Calculates attendance percentage
- Finalizes all metrics for reporting

#### 5. View Presence Check History
```javascript
GET /api/presence/attendance/{attendance_id}/history
Authorization: Bearer {token}
```

**Response:**
```json
{
  "attendance": { ... },
  "student": { ... },
  "event": { ... },
  "checks": [
    {
      "id": 1,
      "checked_at": "2026-12-02 09:00:00",
      "verification_method": "barcode",
      "status": "present",
      "location_verified": true
    },
    ...
  ],
  "summary": {
    "total_checks": 8,
    "present_checks": 7,
    "warning_checks": 1,
    "absent_checks": 0
  }
}
```

## 🤖 Automated Monitoring

### Artisan Command

Monitor ongoing events automatically:

```bash
# Monitor all ongoing events
php artisan presence:monitor

# Monitor specific event
php artisan presence:monitor --event_id=5
```

**Output:**
```
🔍 Monitoring event presence...

📍 Monitoring: Annual General Assembly
   ✓ Present: 135
   ⚠ Warnings: 10
   ✗ Presumed Absent: 5

   Students with warnings:
   - Juan Dela Cruz (not seen for 22 min)
   - Maria Santos (not seen for 25 min)

   Students marked absent:
   - Pedro Rodriguez (not seen for 35 min)

✓ Monitoring completed!
```

### Schedule Automatic Monitoring

Add to `app/Console/Kernel.php`:

```php
protected function schedule(Schedule $schedule)
{
    // Monitor ongoing events every 10 minutes
    $schedule->command('presence:monitor')
             ->everyTenMinutes()
             ->when(function () {
                 return Event::where('status', 'ongoing')->exists();
             });
}
```

## 📱 Mobile App Integration

### Student Workflow

1. **Initial Check-In**
   - Student scans barcode/uses face recognition
   - Creates attendance record
   - Starts presence monitoring timer

2. **Periodic Presence Checks**
   - App shows timer: "Next check-in in 12 minutes"
   - Push notification at 15 minutes: "Time to verify presence"
   - Student scans barcode or uses face recognition
   - System records presence check

3. **Warning State (20+ minutes)**
   - App shows warning banner: "⚠️ Check in now to avoid absence"
   - Push notification: "URGENT: Verify your presence immediately"
   - Student must check in ASAP

4. **Absent State (30+ minutes)**
   - Marked absent in system
   - Fine may be applied
   - Student can still check back in

5. **Event End**
   - Final metrics calculated
   - Attendance percentage determined
   - Report generated

### UI Components Needed

#### Presence Status Badge
```jsx
<View style={styles.presenceStatus}>
  {status === 'present' && (
    <>
      <Icon name="checkmark-circle" color="green" />
      <Text>✓ Present</Text>
      <Text>Next check: {nextCheckTime}</Text>
    </>
  )}
  {status === 'check_needed' && (
    <>
      <Icon name="time" color="orange" />
      <Text>⏰ Time to Check In</Text>
      <Button onPress={handleQuickCheck}>Verify Presence</Button>
    </>
  )}
  {status === 'warning' && (
    <>
      <Icon name="warning" color="red" />
      <Text>⚠️ Check In Now!</Text>
      <Button onPress={handleQuickCheck}>Verify Immediately</Button>
    </>
  )}
  {status === 'absent' && (
    <>
      <Icon name="close-circle" color="red" />
      <Text>❌ Marked Absent</Text>
      <Button onPress={handleQuickCheck}>Check Back In</Button>
    </>
  )}
</View>
```

#### Presence Timer
```jsx
function PresenceTimer({ attendance }) {
  const [timeLeft, setTimeLeft] = useState(null);
  
  useEffect(() => {
    // Calculate time until next check
    const nextCheck = new Date(attendance.last_seen_at);
    nextCheck.setMinutes(nextCheck.getMinutes() + 15);
    
    const interval = setInterval(() => {
      const now = new Date();
      const diff = nextCheck - now;
      setTimeLeft(Math.max(0, Math.floor(diff / 60000)));
    }, 1000);
    
    return () => clearInterval(interval);
  }, [attendance]);
  
  return (
    <Text>Next check in: {timeLeft} minutes</Text>
  );
}
```

## 📈 Reports & Analytics

### Attendance Percentage Report

After event completion:
```sql
SELECT 
  s.student_id,
  s.first_name,
  s.last_name,
  a.check_in_time,
  a.check_out_time,
  a.attendance_duration_minutes,
  a.required_duration_minutes,
  a.attendance_percentage,
  a.presence_checks,
  a.absence_warnings,
  a.left_early
FROM attendances a
JOIN students s ON a.student_id = s.id
WHERE a.event_id = ?
ORDER BY a.attendance_percentage DESC
```

### Presence Check Summary
```sql
SELECT 
  DATE_FORMAT(checked_at, '%H:00') as hour,
  COUNT(*) as total_checks,
  SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_count,
  SUM(CASE WHEN status = 'warning' THEN 1 ELSE 0 END) as warning_count,
  SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent_count
FROM presence_checks
WHERE event_id = ?
GROUP BY hour
ORDER BY hour
```

## 🎯 Best Practices

### For Event Organizers

1. **Announce the System**
   - Inform students about presence monitoring before event
   - Explain 15-minute check intervals
   - Show how to use quick check feature

2. **Strategic Placement**
   - Place barcode scanners/face recognition at multiple points
   - Make it easy for students to check in periodically

3. **Monitor in Real-Time**
   - Keep dashboard open during event
   - Watch for students with warnings
   - Send reminders to those missing checks

4. **Configure Appropriately**
   - Adjust thresholds for event type
   - Longer events may need longer intervals
   - Short workshops: 10-min intervals
   - Full-day seminars: 20-min intervals

### For Students

1. **Set Reminders**
   - Enable push notifications
   - Set phone alarm for every 15 minutes
   - Don't forget to check in!

2. **Stay in Venue**
   - Presence monitoring ensures you stay
   - Quick bathroom breaks OK (under 15 min)
   - Extended absences will be detected

3. **Check Your Status**
   - Regularly view your presence status
   - Don't wait for warnings
   - Proactive checking is better

## 🚨 Troubleshooting

### "Student marked absent but was present"

**Causes:**
- Student forgot to check in periodically
- Technical issue with scanner/app
- Network connectivity problems

**Solution:**
- Officer can manually add presence check
- Review presence check history
- Adjust if legitimate technical issue

### "Too many false warnings"

**Solution:**
- Increase CHECK_INTERVAL_MINUTES
- Increase WARNING_THRESHOLD_MINUTES
- Consider event type and duration

### "Students leaving and coming back"

**Behavior:**
- System tracks all presence checks
- Attendance percentage shows actual time present
- Multiple gaps will lower percentage
- Fines may apply if percentage too low

## 📊 Metrics Explained

### Attendance Duration
```
Duration = Check-Out Time - Check-In Time
(or Last Seen - Check-In if no check-out)
```

### Attendance Percentage
```
Percentage = (Attendance Duration / Required Duration) × 100
Capped at 100% max
```

**Example:**
- Event: 9:00 AM - 12:00 PM (3 hours = 180 min)
- Student: Checked in 9:00 AM, left 11:30 AM (150 min)
- Percentage: (150 / 180) × 100 = 83.33%

### Presence Check Count
- Number of times student verified presence
- Minimum expected: Event Duration / Check Interval
- 3-hour event ÷ 15-min interval = 12 checks expected

## 🔐 Security & Privacy

- GPS coordinates optional (not required)
- Location verification radius-based
- All checks timestamped and auditable
- Cannot forge presence checks (tied to authentication)
- Automated monitoring prevents gaming the system

---

**Version**: 1.0  
**Last Updated**: December 2026  
**Maintained by**: U-EventTrack Development Team
