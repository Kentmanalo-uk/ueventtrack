# U-EVENTTRACK v2.0 - Testing Guide

This guide helps you test all dynamic features and verify the system works correctly.

---

## 🚀 Quick Start Testing

### 1. Start Backend (Laravel)
```bash
cd backend
php artisan serve
# Backend now running at http://localhost:8000
```

### 2. Start Frontend (React Dashboard)
```bash
cd frontend
npm run dev
# Frontend now running at http://localhost:5173
```

### 3. Start Mobile App (React Native)
```bash
cd USG_app
npm start
# Expo DevTools will open
# Scan QR code with Expo Go app on your phone
```

---

## ✅ Feature Testing Checklist

### BACKEND API Tests

#### Test 1: Dashboard Statistics (Dynamic Data)
```bash
# Method: GET
# URL: http://localhost:8000/api/dashboard
# Headers: Cookie: Laravel session
# Expected: JSON with all statistics from database

# Test what to verify:
✓ totalStudents = COUNT(students WHERE status='active')
✓ totalEvents = COUNT(events)
✓ totalAttendance = COUNT(attendances)
✓ totalPresent, totalLate, totalAbsent from actual data
✓ attendanceRate calculated correctly
✓ totalFinesCollected, totalFinesUnpaid from fines table
✓ chartLabels, chartValues from real attendance records
```

**Using Postman/Insomnia:**
1. Login first at `/api/login` (POST with email & password)
2. Use session cookie for dashboard request
3. Verify all numbers match database

**Using Browser:**
1. Login to admin dashboard
2. Open DevTools → Network tab
3. Watch `/api/dashboard` request
4. Inspect response JSON

#### Test 2: GPS Geofencing Check-in
```bash
# Method: POST
# URL: http://localhost:8000/api/checkin
# Headers: 
#   Authorization: Bearer {student_token}
#   Content-Type: application/json
# Body:
{
  "event_id": 1,
  "verification_method": "barcode",
  "location_lat": 14.5234,
  "location_lng": 121.0345
}
```

**Test Cases:**

**Case A: Inside Venue (Should Succeed)**
- Set event venue: lat=14.5234, lng=121.0345, radius=100
- Student location: lat=14.5235, lng=121.0346 (≈15m away)
- Expected: 201 Created, attendance record created

**Case B: Outside Venue (Should Fail)**
- Set event venue: lat=14.5234, lng=121.0345, radius=100
- Student location: lat=14.5250, lng=121.0360 (≈200m away)
- Expected: 422 Unprocessable, error "LOCATION_VERIFICATION_FAILED"
- Response should include distance and radius

**Case C: No GPS (Location Optional)**
- Set event: require_location=false
- Don't send location_lat/location_lng
- Expected: 201 Created (location not required)

**Case D: No GPS (Location Required)**
- Set event: require_location=true
- Don't send location_lat/location_lng
- Expected: 422 Unprocessable, error "LOCATION_REQUIRED"

**Case E: Duplicate Check-in**
- Check in once successfully
- Try to check in again to same event
- Expected: 422 Unprocessable, error "ALREADY_CHECKED_IN"

#### Test 3: Student Authentication
```bash
# Mobile Login
# Method: POST
# URL: http://localhost:8000/api/mobile/login
# Body:
{
  "email": "student@example.com",
  "password": "password123"
}

# Expected Response:
{
  "token": "1|randomtoken...",
  "user": {
    "id": 1,
    "name": "John Doe",
    "email": "student@example.com",
    "role": "student"
  },
  "student": { ... },
  "role": "student"
}

# Save the token for subsequent requests
```

---

### FRONTEND Tests

#### Test 1: Dynamic Dashboard Load
1. **Login to Admin Dashboard**
   - Go to `http://localhost:5173`
   - Login with admin credentials

2. **Verify Statistics Display**
   - Main cards show actual counts from database
   - Attendance stats cards visible
   - Fine stats cards visible
   - All numbers match database records

3. **Verify Charts**
   - Monthly bar chart shows real data
   - Daily area chart shows current month data
   - Hover tooltips work
   - Chart animates on load

4. **Verify Lists**
   - Recent attendance table shows last 10 records
   - Student names and events display correctly
   - Timestamps formatted properly
   - Upcoming events list shows next 5 events

5. **Verify Auto-Refresh**
   - Wait 30 seconds
   - Check "Updated HH:MM" timestamp changes
   - Or click "Refresh" button manually
   - Loading indicator shows briefly

#### Test 2: Event Management
1. **Create New Event**
   - Go to Events page
   - Click "Create Event"
   - Fill all fields including:
     - Event name, date, time
     - Venue name
     - GPS coordinates (use Google Maps)
     - Venue radius (meters)
     - Toggle "Require Location" checkbox
     - Select event type (full_day/morning_only/afternoon_only)
   - Save event

2. **Verify Event Created**
   - Event appears in list
   - Status is "upcoming"
   - View event details
   - Verify barcode displays (EVENT-{id} format)

3. **Edit Event GPS Settings**
   - Open event for editing
   - Change venue coordinates
   - Change radius
   - Toggle require_location
   - Save and verify changes

---

### MOBILE APP Tests

#### Test 1: Mobile Login
1. **Open App in Expo Go**
   - Launch USG_app
   - Should see Home/Login screen

2. **Register New Student (if needed)**
   - Tap "Register" or "Sign Up"
   - Fill form:
     - Student ID
     - First name, Last name
     - Email
     - Course (e.g., BSIT)
     - Year level (1-4)
     - Password
   - Submit registration
   - Should succeed and navigate to login

3. **Login as Student**
   - Enter student email & password
   - Tap "Login"
   - Should receive token and navigate to dashboard

#### Test 2: Student Dashboard (Dynamic)
1. **Verify Statistics Display**
   - Total events attended
   - Upcoming events count
   - Attendance rate
   - Recent check-ins list

2. **Verify Data is Real**
   - Open backend database
   - Compare counts with what's shown in app
   - Should match exactly

#### Test 3: Event Scanner with GPS

**Setup: Create Test Event**
1. In admin dashboard, create event:
   - Name: "GPS Test Event"
   - Date: Today
   - Start: Current time - 1 hour
   - End: Current time + 2 hours
   - Status: Will auto-update to "ongoing"
   - Venue: "Test Venue"
   - Venue coordinates: Your current location (use phone GPS)
   - Radius: 100 meters
   - Require Location: ✓ (checked)

2. Print or display event barcode:
   - Barcode value: `EVENT-{event_id}`
   - You can use online barcode generator or view in admin

**Test A: Successful Check-in (Inside Venue)**
1. Stand within 100m of venue coordinates
2. Open mobile app
3. Navigate to Events or Scanner
4. Tap "Scan Barcode" or "Check In"
5. Scan the event barcode
6. **Expected:**
   - App requests location permission (if first time)
   - Loading indicator shows "Processing check-in..."
   - Success alert appears:
     ```
     ✓ Check-in Successful!
     
     Welcome, John Doe!
     
     Status: On Time ✓
     Course: BSIT
     Year: 2
     ```
   - Auto-navigates back after 2 seconds

**Test B: Failed Check-in (Outside Venue)**
1. Move to location >100m away from venue
2. Open mobile app
3. Tap "Scan Barcode"
4. Scan the event barcode
5. **Expected:**
   - App gets your GPS location
   - Loading indicator shows
   - Error alert appears:
     ```
     ⚠️ Check-in Failed
     
     You must be at the event venue to check in.
     
     You are 234m from the venue.
     Required: Within 100m
     ```
   - "Retry" button available

**Test C: Duplicate Check-in Prevention**
1. Check in successfully once
2. Try to scan same event barcode again
3. **Expected:**
   - Error alert:
     ```
     ⚠️ Check-in Failed
     
     You have already checked in for this event.
     
     Original check-in time: Jan 15, 2026 2:30 PM
     Status: present
     ```

**Test D: Check-in Without GPS Permission**
1. Disable location services on phone
2. Try to check in
3. **Expected:**
   - App requests permission
   - If denied and event requires location:
     ```
     ⚠️ Check-in Failed
     
     Location verification is required for this event.
     Please enable GPS and try again.
     ```

#### Test 4: Events List (Dynamic)
1. **Open Events Screen**
   - Should show list of upcoming/ongoing events
   - Pull down to refresh

2. **Verify Data**
   - Events match what's in admin dashboard
   - Status badges show correct state (ongoing/upcoming)
   - Event details display correctly

---

## 🔍 Database Verification Queries

Use these SQL queries to verify data matches what's shown in app:

```sql
-- Check total active students
SELECT COUNT(*) FROM students WHERE status = 'active' AND archived = 0;

-- Check total events
SELECT COUNT(*) FROM events;

-- Check total attendance records
SELECT COUNT(*) FROM attendances;

-- Check attendance breakdown
SELECT 
  status,
  COUNT(*) as count
FROM attendances
GROUP BY status;

-- Check fine statistics
SELECT 
  payment_status,
  COUNT(*) as count,
  SUM(amount) as total_amount
FROM fines
GROUP BY payment_status;

-- Check recent attendance
SELECT 
  a.id,
  CONCAT(s.first_name, ' ', s.last_name) as student_name,
  e.event_name,
  a.status,
  a.check_in_time,
  a.location_verified
FROM attendances a
JOIN students s ON a.student_id = s.id
JOIN events e ON a.event_id = e.id
ORDER BY a.check_in_time DESC
LIMIT 10;

-- Check event GPS settings
SELECT 
  id,
  event_name,
  venue,
  venue_lat,
  venue_lng,
  venue_radius,
  require_location,
  status
FROM events
WHERE status IN ('upcoming', 'ongoing');

-- Calculate distance for a specific attendance
-- (Replace values with actual coordinates)
SELECT 
  a.id,
  e.event_name,
  a.location_lat as student_lat,
  a.location_lng as student_lng,
  e.venue_lat,
  e.venue_lng,
  (
    6371000 * 2 * ASIN(SQRT(
      POWER(SIN((RADIANS(e.venue_lat) - RADIANS(a.location_lat)) / 2), 2) +
      COS(RADIANS(a.location_lat)) * COS(RADIANS(e.venue_lat)) *
      POWER(SIN((RADIANS(e.venue_lng) - RADIANS(a.location_lng)) / 2), 2)
    ))
  ) as distance_meters,
  e.venue_radius,
  a.location_verified
FROM attendances a
JOIN events e ON a.event_id = e.id
WHERE a.location_lat IS NOT NULL
ORDER BY a.id DESC
LIMIT 5;
```

---

## 🐛 Common Issues & Solutions

### Issue 1: "Event does not exist" error
**Cause:** Barcode scanned has invalid format or non-existent event ID
**Solution:**
- Verify barcode format is `EVENT-{id}` where {id} is actual event ID
- Check event exists in database: `SELECT * FROM events WHERE id = X;`
- Generate new barcode for valid event

### Issue 2: GPS location not captured
**Cause:** Location permission not granted or GPS unavailable
**Solution:**
- Check phone location services are enabled
- Grant location permission to Expo Go app
- Try outdoors for better GPS signal
- Check Expo Location package installed: `expo install expo-location`

### Issue 3: Dashboard shows zeros
**Cause:** Database is empty or API not connecting
**Solution:**
- Check Laravel backend is running
- Verify `.env` database credentials
- Run migrations: `php artisan migrate`
- Seed test data if needed
- Check browser console for API errors

### Issue 4: "CORS error" in browser
**Cause:** Frontend and backend on different domains
**Solution:**
- Backend already has CORS config
- Verify `cors.php` allows frontend URL
- Use `withCredentials: true` in axios
- Check CSRF cookie is being sent

### Issue 5: Mobile app can't connect to API
**Cause:** Wrong API_BASE_URL or backend not accessible
**Solution:**
- Find your computer's local IP: `ipconfig` (Windows) or `ifconfig` (Mac/Linux)
- Update `USG_app/src/config/api.jsx`:
  ```javascript
  export const API_BASE_URL = 'http://YOUR_IP:8000/api';
  ```
- Ensure phone and computer on same WiFi network
- Disable firewall temporarily to test
- For production, use actual domain: `https://ueventtrack.online/api`

### Issue 6: Haversine distance seems wrong
**Cause:** Coordinates in wrong format or calculation error
**Solution:**
- Verify coordinates are decimal degrees (not DMS)
- Latitude: -90 to 90
- Longitude: -180 to 180
- Example valid: lat=14.5234, lng=121.0345
- Use Google Maps to get exact coordinates
- Backend Haversine formula is correct (6371000m Earth radius)

---

## 📊 Testing Tools

### Recommended Tools
1. **Postman** - API testing (https://www.postman.com/)
2. **MySQL Workbench** - Database inspection
3. **React DevTools** - Frontend debugging
4. **Expo DevTools** - Mobile debugging
5. **GPS Coordinates Finder** - https://www.latlong.net/

### Sample Postman Collection
Create collection with these requests:
- Login (POST /api/login)
- Dashboard (GET /api/dashboard)
- Mobile Login (POST /api/mobile/login)
- Check-in (POST /api/checkin)
- Active Events (GET /api/events/active)
- Student Dashboard (GET /api/student-dashboard)

---

## ✅ Sign-off Checklist

Before deploying to production, verify:

**Backend:**
- [ ] All migrations executed
- [ ] Database populated with at least 1 admin user
- [ ] `.env` configured correctly
- [ ] API routes accessible
- [ ] GPS validation works
- [ ] Error messages are user-friendly

**Frontend:**
- [ ] Dashboard loads all statistics
- [ ] Charts display real data
- [ ] No hardcoded values
- [ ] Auto-refresh works
- [ ] All navigation links work

**Mobile:**
- [ ] API_BASE_URL points to production
- [ ] Login works
- [ ] Scanner opens
- [ ] GPS permission requested
- [ ] Check-in succeeds inside venue
- [ ] Check-in rejected outside venue
- [ ] Error messages are clear

**Documentation:**
- [ ] README updated
- [ ] API documentation complete
- [ ] Admin user guide created
- [ ] Student user guide created

---

**Happy Testing!** 🎉

If you encounter any issues not covered here, check the logs:
- Backend: `storage/logs/laravel.log`
- Frontend: Browser console
- Mobile: Expo console

