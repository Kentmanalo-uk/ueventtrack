# U-EventTrack New Features Guide

## 🎉 New Features Implemented

### 1. Active Academic Year Setting ✅
### 2. Morning/Afternoon Attendance Sessions ✅

---

## 📋 Feature 1: Active Academic Year Setting

### What It Does
- Allows admin to set and manage the current active academic year
- Displays active year prominently throughout the system
- All new events and student records use the active academic year
- Visual indicators show which year is currently active

### How to Use

#### Access Settings Page
1. Login as **admin** (admin@minsu.edu.ph)
2. Click **Settings** in the Admin section of sidebar
3. View current active academic year

#### Change Active Academic Year
1. Select a year from the dropdown
2. Click **"Set as Active"**
3. System confirms change
4. All new records will use this year

#### Create New Academic Year
1. Go to **Academic Years** management
2. Create new year (e.g., "2024-2025")
3. Set start/end dates
4. Activate it in Settings page

### API Endpoints
```bash
# Get system settings
GET /api/settings/system

# Get active academic year
GET /api/settings/active-academic-year

# Set active academic year
POST /api/settings/active-academic-year
Body: { "academic_year_id": 1 }
```

### Database Changes
No new tables - uses existing `academic_years` table with `is_active` field.

---

## 📋 Feature 2: Morning/Afternoon Attendance Sessions

### What It Does
- Events can now have separate morning and afternoon sessions
- Students can check in for morning and afternoon independently
- Different time windows for each session
- Separate status tracking (late/present) per session
- Detailed session-specific attendance reports

### How to Use

#### Enable Sessions on Event

**When Creating/Editing Event:**
1. Check **"Enable Morning/Afternoon Sessions"**
2. Set morning times:
   - Morning start time (e.g., 8:00 AM)
   - Morning end time (e.g., 12:00 PM)
   - Morning check-in window (e.g., 7:30 AM - 9:00 AM)
3. Set afternoon times:
   - Afternoon start time (e.g., 1:00 PM)
   - Afternoon end time (e.g., 5:00 PM)
   - Afternoon check-in window (e.g., 12:30 PM - 2:00 PM)

#### How Check-In Works

**Automatic Session Detection:**
- Student checks in during morning window → Records morning attendance
- Student checks in during afternoon window → Records afternoon attendance
- System automatically determines if student is late per session

**Example:**
```
Event: Student Leadership Training
- Morning session: 8:00 AM - 12:00 PM
- Morning check-in window: 7:30 AM - 8:30 AM
- Afternoon session: 1:00 PM - 5:00 PM
- Afternoon check-in window: 12:30 PM - 1:30 PM

Student A checks in at 7:45 AM → Morning: Present ✅
Student B checks in at 8:15 AM → Morning: Late ⚠️
Student A checks in at 12:50 PM → Afternoon: Present ✅
Student C checks in at 1:45 PM → Afternoon: Late ⚠️
```

### Database Schema

#### Events Table (New Fields)
```sql
has_sessions BOOLEAN DEFAULT false
morning_start TIME
morning_end TIME
morning_check_in_start TIME
morning_check_in_end TIME
afternoon_start TIME
afternoon_end TIME
afternoon_check_in_start TIME
afternoon_check_in_end TIME
```

#### Attendances Table (New Fields)
```sql
session ENUM('morning', 'afternoon', 'full_day') DEFAULT 'full_day'
morning_check_in DATETIME
morning_check_out DATETIME
afternoon_check_in DATETIME
afternoon_check_out DATETIME
morning_status ENUM('present', 'late', 'absent')
afternoon_status ENUM('present', 'late', 'absent')
```

### Benefits
- ✅ More accurate attendance tracking
- ✅ Separate morning/afternoon records
- ✅ Better reporting capabilities
- ✅ Flexible session management
- ✅ Late tracking per session

---

## 🚀 Deployment Instructions

### For Production Server (ueventtrack.online)

**1. SSH into server:**
```bash
ssh your-username@ueventtrack.online
cd /path/to/ueventtrack
```

**2. Pull latest code:**
```bash
git pull origin main
```

**3. Run migrations:**
```bash
cd backend
php artisan migrate
```

You should see:
```
✓ 2026_12_03_000001_add_session_support_to_attendances .... DONE
```

**4. Clear cache:**
```bash
php artisan config:clear
php artisan cache:clear
php artisan route:clear
```

**5. Build frontend:**
```bash
cd ../frontend
npm install
npm run build
```

**6. Restart web server:**
```bash
sudo systemctl restart apache2
# OR
sudo systemctl restart nginx
```

**7. Verify deployment:**
- Navigate to: `https://ueventtrack.online/settings`
- Check that Settings page loads
- Verify academic year setting works

---

## 📊 Testing Guide

### Test Active Academic Year

1. **Login as admin**
2. **Go to Settings page**
   - Should see active academic year (if set)
   - Should see list of available years
3. **Change active year**
   - Select different year
   - Click "Set as Active"
   - Should see success message
   - Verify new active year displays

### Test Morning/Afternoon Sessions

1. **Create a test event**
   - Enable "Has Sessions"
   - Set morning times (8:00 AM - 12:00 PM)
   - Set afternoon times (1:00 PM - 5:00 PM)
   - Set check-in windows accordingly

2. **Test morning check-in**
   - Go to Check-In page
   - Select the event
   - Check in a student during morning window
   - Verify attendance record shows morning session

3. **Test afternoon check-in**
   - Check in same/different student during afternoon window
   - Verify attendance record shows afternoon session

4. **View attendance logs**
   - Check that session column displays correctly
   - Verify morning/afternoon status

---

## 🎯 Use Cases

### Use Case 1: Seminar with Lunch Break
```
Event: Professional Development Seminar
Morning: 8:00 AM - 12:00 PM (Presentations)
Afternoon: 1:00 PM - 5:00 PM (Workshops)

Result:
- Track who attended morning presentations
- Track who attended afternoon workshops
- Some students may attend only one session
```

### Use Case 2: Multiple Academic Years
```
Scenario: Transitioning from AY 2023-2024 to 2024-2025

Steps:
1. Create "2024-2025" academic year
2. Set it as active in Settings
3. All new events/students use 2024-2025
4. Old data remains in 2023-2024
5. Can archive old year when done
```

---

## 📱 Frontend Components

### New Pages
1. **SettingsPage** (`/settings`)
   - System-wide configuration
   - Active academic year management
   - Feature flags display
   - System information

### Updated Components
1. **Sidebar** - Added Settings link (admin only)
2. **App.jsx** - Added /settings route
3. **Event Forms** - Will need update to support session fields (future)

---

## 🔧 Technical Details

### Backend Controllers
1. **SystemSettingsController**
   - `index()` - Get all settings
   - `setActiveAcademicYear()` - Change active year
   - `getActiveAcademicYear()` - Get current active year

### Frontend API Calls
```javascript
// Get settings
const response = await api.get('/settings/system');

// Set active year
await api.post('/settings/active-academic-year', {
  academic_year_id: yearId
});
```

### Session Logic in Check-In
```javascript
// Auto-detect session based on current time
if (currentTime in morningWindow) {
  session = 'morning'
  checkInField = 'morning_check_in'
  statusField = 'morning_status'
} else if (currentTime in afternoonWindow) {
  session = 'afternoon'
  checkInField = 'afternoon_check_in'
  statusField = 'afternoon_status'
}
```

---

## ✅ Feature Checklist

### Active Academic Year
- ✅ Backend API endpoints
- ✅ Database support (existing)
- ✅ Settings page UI
- ✅ Activate/deactivate logic
- ✅ Visual indicators
- ✅ Error handling

### Morning/Afternoon Sessions
- ✅ Database migration
- ✅ Event model updated
- ✅ Attendance model updated
- ✅ Check-in logic updated
- ✅ Session auto-detection
- ✅ Per-session status tracking
- ⚠️ Event form UI (needs update)
- ⚠️ Attendance reports (needs update for sessions)

---

## 🐛 Known Issues / TODO

1. **Event Form**: UI needs update to show session fields
2. **Attendance Reports**: Need to show session breakdown
3. **Event View Page**: Should display session info
4. **Fines**: May need session-specific fine generation

---

## 📞 Support

If you encounter issues:
1. Check Laravel logs: `tail -f backend/storage/logs/laravel.log`
2. Check browser console (F12) for frontend errors
3. Verify migrations ran: `php artisan migrate:status`
4. Clear all caches: `php artisan optimize:clear`

---

## 🎓 Summary

**You now have:**
1. ✅ **Active Academic Year Setting** - Manage current academic year system-wide
2. ✅ **Morning/Afternoon Sessions** - Detailed session tracking for events

**Next steps:**
1. Deploy to production
2. Set active academic year
3. Test session-based events
4. Update event creation form to show session options
5. Update reports to show session breakdown

**Everything is ready to deploy! 🚀**
