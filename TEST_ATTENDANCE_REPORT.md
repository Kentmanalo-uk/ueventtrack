# Testing Attendance Reports

## Issue
- Events not showing in event-specific filter
- No data showing in table despite people being present/late

## Steps to Test

### 1. Check Database
Open your browser console and run on the frontend:
```javascript
// Check if events are loading
fetch('/api/events').then(r => r.json()).then(d => console.log('Events:', d))

// Check if attendance report loads
fetch('/api/attendance-report/overall?period=all').then(r => r.json()).then(d => console.log('Overall Report:', d))

// Check specific event (replace 39 with your event ID)
fetch('/api/attendance-report/event/39').then(r => r.json()).then(d => console.log('Event Report:', d))
```

### 2. Verify Data Structure

#### Expected Overall Report Response:
```json
{
  "period": "all",
  "total_events": 5,
  "total_students": 100,
  "summary": {
    "present": 350,
    "late": 120,
    "absent": 30,
    "attendance_rate": 94.00
  },
  "events": [
    {
      "event_id": 39,
      "event_name": "USG Assembly",
      "event_date": "2026-12-03",
      "venue": "Auditorium",
      "academic_year_id": 1,
      "present": 70,
      "late": 20,
      "absent": 10,
      "attendance_rate": 90.00
    }
  ]
}
```

#### Expected Event Report Response:
```json
{
  "event": {
    "id": 39,
    "name": "USG Assembly",
    "date": "2026-12-03"
  },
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
      "first_name": "Juan",
      "last_name": "Dela Cruz",
      "course": "BSIT",
      "year_level": "3",
      "status": "present",
      "check_in_time": "2026-12-03 07:55:00"
    },
    {
      "student_id": "2021-00002",
      "first_name": "Maria",
      "last_name": "Santos",
      "course": "BSIT",
      "year_level": "3",
      "status": "late",
      "check_in_time": "2026-12-03 08:30:00"
    }
  ]
}
```

### 3. Check Browser Console

Open the Attendance Reports page and check the console for:
```
Loaded events: X events
Sample event: { id: 39, event_name: "...", academic_year_id: 1 }
Overall report response: { ... }
Event report response: { ... }
```

### 4. Common Issues & Fixes

#### Issue: Events dropdown is empty
**Cause**: Events not loading or no events in database
**Fix**: 
```bash
# Check if events exist
cd backend
php artisan tinker
>>> App\Models\Event::count()
>>> App\Models\Event::first()
```

#### Issue: "No data available" in table
**Cause**: 
1. No event selected (event-specific mode)
2. No attendances in database
3. API returning wrong structure

**Fix**:
```bash
# Check attendances
cd backend
php artisan tinker
>>> App\Models\Attendance::count()
>>> App\Models\Attendance::with('student', 'event')->first()
```

#### Issue: Summary cards show 0
**Cause**: Response keys don't match (total_present vs present)
**Fix**: Updated backend to use `present`, `late`, `absent` (done ✅)

#### Issue: Filter by academic year doesn't work
**Cause**: Events missing `academic_year_id`
**Fix**: Updated backend to include `academic_year_id` (done ✅)

### 5. Manual Verification Steps

1. **Go to Attendance Reports page**
2. **Check Overall Summary view first**
   - Should see summary cards with numbers
   - Should see table with event list
   - Should see present/late/absent counts

3. **Switch to Event-Specific Report**
   - Dropdown should show events
   - Select an event
   - Should see summary cards update
   - Should see table with student list
   - Each student should have status badge (green/yellow/red)

4. **Test Filters**
   - Filter by status (Present/Late/Absent)
   - Filter by course
   - Filter by year level
   - Search student by name/ID

5. **Test Export**
   - Click "Download CSV"
   - Open CSV file
   - Verify all columns present
   - Verify status values correct

### 6. Create Test Data

If no data exists, create test data:

```bash
cd backend

# Seed students
php artisan db:seed --class=StudentSeeder

# Create a test event (via web UI or API)
# Check in students (use test script)
php test_late_fine.php
```

### 7. Clear Caches

If changes don't reflect:

```bash
cd backend
php artisan config:clear
php artisan cache:clear
php artisan route:clear
php artisan view:clear
```

Frontend (browser):
- Hard refresh: Ctrl + Shift + R
- Clear browser cache
- Open DevTools → Network tab → Disable cache

### 8. Check API Directly

Use browser or Postman:

```
GET http://localhost:8000/api/events
Authorization: Bearer YOUR_TOKEN

GET http://localhost:8000/api/attendance-report/overall?period=all
Authorization: Bearer YOUR_TOKEN

GET http://localhost:8000/api/attendance-report/event/39
Authorization: Bearer YOUR_TOKEN
```

### 9. Database Query

Check data directly:

```sql
-- Check events
SELECT id, event_name, event_date, academic_year_id FROM events;

-- Check attendances with status
SELECT 
    a.id,
    a.student_id,
    s.first_name,
    s.last_name,
    e.event_name,
    a.status,
    a.check_in_time
FROM attendances a
JOIN students s ON a.student_id = s.id
JOIN events e ON a.event_id = e.id
ORDER BY a.created_at DESC
LIMIT 10;

-- Count by status
SELECT 
    e.event_name,
    COUNT(CASE WHEN a.status = 'present' THEN 1 END) as present,
    COUNT(CASE WHEN a.status = 'late' THEN 1 END) as late
FROM events e
LEFT JOIN attendances a ON e.id = a.event_id
GROUP BY e.id, e.event_name;
```

### 10. Expected Result

After fixes, you should see:

✅ Events dropdown populated with event names and dates
✅ Summary cards showing counts (green/yellow/red)
✅ Table populated with student data
✅ Status badges colored correctly
✅ Filters working (status, course, year)
✅ CSV export working
✅ Academic year filter affecting event list

---

## Troubleshooting Checklist

- [ ] Events exist in database
- [ ] Attendances exist with status field populated
- [ ] API endpoints returning correct structure
- [ ] Frontend receiving data correctly
- [ ] Console shows loaded events
- [ ] Console shows report data
- [ ] No CORS errors in network tab
- [ ] No 404 errors for API calls
- [ ] Authentication token valid
- [ ] Academic year IDs match
- [ ] Browser cache cleared

## Need Help?

If still not working:
1. Check browser console for errors
2. Check Network tab for API responses
3. Check Laravel logs: `backend/storage/logs/laravel.log`
4. Enable debug mode: Set `APP_DEBUG=true` in `.env`

---

**Last Updated**: December 3, 2026
**Status**: Fixed ✅
