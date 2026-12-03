# U-EventTrack v2.0.0 - System State Before Recent Updates

**Snapshot Date:** December 2, 2026 (Before GPS Validation & Monitoring Updates)
**Last Stable Commit:** `189d3f4 - Implement automatic background location tracking in mobile app`

---

## Table of Contents
1. [System Overview](#system-overview)
2. [Core Features](#core-features)
3. [Architecture](#architecture)
4. [Database Schema](#database-schema)
5. [API Endpoints](#api-endpoints)
6. [Frontend Components](#frontend-components)
7. [Mobile App Features](#mobile-app-features)
8. [Attendance Flow](#attendance-flow)
9. [Event Management](#event-management)
10. [Student Management](#student-management)

---

## System Overview

### Tech Stack

**Backend:**
- Framework: Laravel 10.x
- Database: MySQL
- PHP Version: 8.1+
- API: RESTful JSON API
- Authentication: Laravel Sanctum (Bearer Token)

**Frontend (Admin Dashboard):**
- Framework: React 18.x + Vite
- UI Library: Tailwind CSS
- State Management: React Hooks
- Routing: React Router v6
- HTTP Client: Axios
- Notifications: React Toastify

**Mobile App:**
- Framework: React Native + Expo
- Platform: Android
- Min SDK: 21 (Android 5.0)
- Target SDK: Latest
- Navigation: React Navigation
- Location: Expo Location
- Camera: Expo Camera

---

## Core Features

### 1. Authentication System

#### Admin Authentication
- Login with email and password
- Token-based authentication
- Session management
- Role: Admin (full access)

#### Student Authentication
- Login with student ID or email
- Token-based authentication
- Profile management
- Role: Student (limited access)

**Files:**
- Backend: `AuthController.php`
- Frontend: `LoginPage.jsx`
- Mobile: `App.jsx` (login section)

### 2. Event Management

#### Event CRUD Operations
- ✅ Create events with details (name, date, time, venue)
- ✅ Edit existing events
- ✅ Delete events (with attendance records cascade)
- ✅ View event details
- ✅ Filter events by status (upcoming, ongoing, completed, cancelled)
- ✅ Search events by name

#### Event Types
- **Full Day:** All-day event (no specific check-in window)
- **Morning Only:** Morning session with optional check-in window
- **Afternoon Only:** Afternoon session with optional check-in window

#### Event Fields
```javascript
{
  id: integer,
  event_name: string,
  description: text (optional),
  event_date: date,
  start_time: time,
  end_time: time,
  venue: string,
  venue_lat: float (optional),
  venue_lng: float (optional),
  venue_radius: integer (default: 200m),
  event_type: enum('full_day', 'morning_only', 'afternoon_only'),
  check_in_start: time (optional),
  check_in_end: time (optional),
  status: enum('upcoming', 'ongoing', 'completed', 'cancelled'),
  created_by: integer (admin user ID),
  created_at: timestamp,
  updated_at: timestamp
}
```

**Venue Options (at this point):**
- Main Auditorium
- University Gymnasium
- IT Building Hall
- Conference Room A
- Conference Room B
- Bongabong Town Plaza
- Open Court
- Library Hall

### 3. Attendance System

#### Check-in Methods
1. **Barcode Scanning** (Primary)
   - Format: `EVENT-{event_id}`
   - Scanned via mobile app camera
   - Instant validation

2. **Facial Recognition** (Secondary)
   - Face enrollment required
   - Face matching during check-in
   - Biometric verification

3. **Manual Check-in** (Admin)
   - Admin can manually check in students
   - Used for troubleshooting

#### Check-in Validation
- ✅ Duplicate check-in prevention (one per student per event)
- ✅ Time-based validation (check-in window for half-day events)
- ✅ Late arrival detection (after event start time)
- ✅ Event status validation (must be upcoming or ongoing)
- ✅ Student status validation (must be active)

#### Attendance Fields
```javascript
{
  id: integer,
  student_id: integer,
  event_id: integer,
  check_in_time: timestamp,
  verification_method: enum('barcode', 'facial', 'manual'),
  location_lat: float (optional),
  location_lng: float (optional),
  location_verified: boolean,
  status: enum('present', 'late'),
  created_at: timestamp,
  updated_at: timestamp
}
```

### 4. Fines & Discount System

#### Fine Generation
- Fines are automatically created for absent students
- Fine amount: Configurable per event
- Fine status: unpaid, paid, waived

#### Semester-Based Discounts
- Discounts applied based on attendance rate per semester
- Calculation: `(present_events / total_events) * 100`
- Discount tiers:
  - 90-100%: 50% discount
  - 80-89%: 30% discount
  - 70-79%: 20% discount
  - Below 70%: No discount

#### Semester Configuration
```javascript
{
  id: integer,
  name: string (e.g., "1st Semester 2025-2026"),
  start_date: date,
  end_date: date,
  is_active: boolean,
  created_at: timestamp,
  updated_at: timestamp
}
```

### 5. Presence Monitoring

#### Continuous Location Tracking
- **Frequency:** Every 10 minutes during event
- **Purpose:** Verify students remain at venue
- **Method:** Background location updates (Expo Location)

#### Presence Status
- **Inside:** Student within venue radius
- **Outside:** Student outside venue radius (potential violation)
- **Unknown:** Location not available

#### Presence Monitoring Fields
```javascript
{
  id: integer,
  attendance_id: integer,
  latitude: float,
  longitude: float,
  recorded_at: timestamp,
  is_within_venue: boolean,
  distance_from_venue: float (meters),
  created_at: timestamp,
  updated_at: timestamp
}
```

### 6. Student Management

#### Student Fields
```javascript
{
  id: integer,
  student_id: string (unique),
  email: string (unique),
  password: string (hashed),
  first_name: string,
  last_name: string,
  middle_name: string (optional),
  course: string,
  year_level: integer,
  semester: string,
  barcode: string (unique),
  face_encoding: text (JSON),
  status: enum('active', 'inactive'),
  created_at: timestamp,
  updated_at: timestamp
}
```

#### Student Operations
- ✅ Register new students
- ✅ View student profiles
- ✅ Edit student information
- ✅ Deactivate/Activate students
- ✅ View attendance history
- ✅ View fines and discounts
- ✅ Face enrollment

### 7. Barcode Generation

#### Barcode Display
- **Format:** CODE128
- **Value:** `EVENT-{event_id}`
- **Display:** Modal with download option
- **Export:** PDF format (A4 size)

#### Barcode Features
- Large, clear display
- Event information header
- Scannable from mobile devices
- Printable for physical display

---

## Architecture

### Request Flow

```
┌─────────────┐
│   Student   │
│  Mobile App │
└──────┬──────┘
       │ 1. Scan Barcode
       │
       ▼
┌─────────────────┐
│  Barcode Value  │
│  EVENT-{id}     │
└──────┬──────────┘
       │ 2. POST /api/checkin
       │
       ▼
┌──────────────────────┐
│  Laravel Backend     │
│  AttendanceController│
└──────┬───────────────┘
       │ 3. Validate
       │
       ▼
┌────────────────┐
│  Validations:  │
│  - Event exists│
│  - Student OK  │
│  - No duplicate│
│  - Time window │
└──────┬─────────┘
       │ 4. Create Attendance
       │
       ▼
┌──────────────────┐
│   MySQL Database │
│   - attendances  │
│   - events       │
│   - students     │
└──────┬───────────┘
       │ 5. Return Response
       │
       ▼
┌──────────────────┐
│   Success Alert  │
│   Mobile App     │
└──────────────────┘
```

### Component Structure

**Frontend (Admin Dashboard):**
```
src/
├── api/
│   ├── eventApi.js          # Event CRUD operations
│   └── studentApi.js        # Student operations
├── components/
│   ├── EventAddModal.jsx    # Create event
│   ├── EventEditModal.jsx   # Edit event
│   ├── EventViewModal.jsx   # View event details
│   ├── BarcodeModal.jsx     # Display barcode
│   ├── Modal.jsx            # Base modal component
│   └── LoadingSpinner.jsx   # Loading indicator
├── pages/
│   ├── DashboardPage.jsx    # Admin dashboard
│   ├── EventsPage.jsx       # Events list
│   ├── StudentsPage.jsx     # Students list
│   ├── AttendancePage.jsx   # Attendance records
│   └── LoginPage.jsx        # Login page
└── App.jsx                  # Main app component
```

**Mobile App:**
```
src/
├── components/
│   ├── BarcodeScanner.jsx      # Camera scanner
│   ├── EventDetailsModal.jsx   # Event info
│   └── FaceEnrollment.jsx      # Face registration
├── screens/
│   ├── DashboardTab.jsx        # Home screen
│   ├── EventsTab.jsx           # Events list
│   ├── ProfileTab.jsx          # User profile
│   └── ScannerTab.jsx          # Barcode scanner
└── App.jsx                     # Main app with navigation
```

---

## Database Schema

### Tables Overview

1. **users** - Admin accounts
2. **students** - Student records
3. **events** - Event information
4. **attendances** - Check-in records
5. **presence_monitoring** - Location tracking logs
6. **fines** - Fine records
7. **semesters** - Semester configuration

### Relationships

```
users (1) ──── (many) events
students (1) ──── (many) attendances
students (1) ──── (many) fines
events (1) ──── (many) attendances
events (1) ──── (many) fines
attendances (1) ──── (many) presence_monitoring
semesters (1) ──── (many) fines
```

### Key Indexes

```sql
-- Events
INDEX idx_event_date ON events(event_date)
INDEX idx_event_status ON events(status)

-- Attendances
INDEX idx_student_id ON attendances(student_id)
INDEX idx_event_id ON attendances(event_id)
UNIQUE idx_student_event ON attendances(student_id, event_id)

-- Students
UNIQUE idx_student_id ON students(student_id)
UNIQUE idx_email ON students(email)
INDEX idx_status ON students(status)
```

---

## API Endpoints

### Authentication
```
POST   /api/register              # Register student
POST   /api/login                 # Student login
POST   /api/admin/login           # Admin login
POST   /api/logout                # Logout
GET    /api/me                    # Get current user
```

### Events
```
GET    /api/events                # List all events (admin)
POST   /api/events                # Create event (admin)
GET    /api/events/{id}           # Get event details
PUT    /api/events/{id}           # Update event (admin)
DELETE /api/events/{id}           # Delete event (admin)
GET    /api/events/public         # Public upcoming events
GET    /api/events/active         # Active events (ongoing)
GET    /api/student-events        # Student's events
GET    /api/events/{id}/analytics # Event analytics
```

### Attendance
```
POST   /api/checkin                       # Process check-in
GET    /api/attendance                    # All attendance records
GET    /api/attendance/event/{eventId}   # Event attendance
GET    /api/attendance/student/{studentId} # Student attendance history
```

### Students
```
GET    /api/students              # List all students (admin)
POST   /api/students              # Create student (admin)
GET    /api/students/{id}         # Get student details
PUT    /api/students/{id}         # Update student (admin)
DELETE /api/students/{id}         # Delete student (admin)
POST   /api/students/{id}/enroll-face # Enroll face biometrics
```

### Presence Monitoring
```
POST   /api/presence/record              # Record presence location
GET    /api/presence/my-status           # Get my presence status
POST   /api/presence/auto-update         # Automatic background update
GET    /api/presence/event/{event}/monitor # Monitor event presence
POST   /api/presence/event/{event}/check-now # Manual presence check
POST   /api/presence/event/{event}/finalize # Finalize event monitoring
GET    /api/presence/attendance/{attendance}/history # Presence history
```

### Reports
```
GET    /api/reports/summary       # Summary report
GET    /api/reports/attendance    # Attendance report
GET    /api/reports/fines         # Fines report
POST   /api/reports/export        # Export reports
```

---

## Frontend Components

### EventsPage.jsx
**Purpose:** Manage all events

**Features:**
- List all events with pagination
- Filter by status (upcoming, ongoing, completed, cancelled)
- Search by event name
- Create, view, edit, delete events
- Generate barcodes
- View live attendance

**State:**
```javascript
const [events, setEvents] = useState([]);
const [pagination, setPagination] = useState(null);
const [loading, setLoading] = useState(true);
const [status, setStatus] = useState('');
const [search, setSearch] = useState('');
```

### BarcodeModal.jsx
**Purpose:** Display event barcode for scanning

**Features:**
- Display barcode in CODE128 format
- Show event information
- Download as PDF
- Large, clear barcode display

**Props:**
```javascript
{
  event: object,     // Event details
  onClose: function  // Close modal callback
}
```

### EventViewModal.jsx
**Purpose:** View event details and attendees

**Features:**
- Event information display
- Attendance summary (total, present, late)
- Attendees list with check-in times
- Edit event button

**Data Structure:**
```javascript
{
  event: {
    id, event_name, description, event_date,
    start_time, end_time, venue, status,
    attendances: [...]
  },
  attendanceCounts: {
    total, present, late
  }
}
```

---

## Mobile App Features

### Dashboard Tab
**Features:**
- Welcome message with student name
- Attendance statistics (rate, streak)
- Next upcoming event
- Recent check-ins list
- Announcements carousel
- Quick access to scanner

### Events Tab
**Features:**
- List upcoming events
- View event details
- Event date, time, venue
- Event status badges
- Pull to refresh

### Scanner Tab
**Features:**
- Camera-based barcode scanner
- Real-time barcode detection
- Auto-focus and flash controls
- Check-in confirmation
- Error handling

### Profile Tab
**Features:**
- Student information display
- Face enrollment option
- Attendance history
- Fines and discounts
- Logout button

---

## Attendance Flow

### Complete Check-in Process

**Step 1: Admin Preparation**
1. Admin creates event with details
2. Admin opens barcode modal
3. Barcode is displayed/printed at venue

**Step 2: Student Arrival**
1. Student arrives at event venue
2. Opens mobile app
3. Navigates to Scanner tab (or taps scanner icon)

**Step 3: Scanning**
1. Camera opens with barcode scanner
2. Student points camera at displayed barcode
3. App detects barcode (EVENT-{id})
4. Barcode value is parsed

**Step 4: Validation**
1. App sends check-in request to backend
2. Backend validates:
   - Event exists and is active
   - Student exists and is active
   - No duplicate check-in
   - Within check-in window (if applicable)
3. Backend determines status (present/late)

**Step 5: Response**
- **Success:** Attendance record created
  - Alert: "Check-in Successful!"
  - Shows status (present/late)
  - Starts background location tracking
  - Dashboard refreshes with new check-in

- **Error:** Appropriate error message
  - Event not found
  - Already checked in
  - Outside check-in window
  - Student not found

**Step 6: Monitoring**
1. Background location tracking starts
2. Location sent every 10 minutes
3. Backend verifies student remains at venue
4. Violations logged if student leaves

---

## Event Management

### Event Creation Workflow

**Step 1: Open Create Modal**
- Click "+ Create Event" button
- Modal opens with form

**Step 2: Fill Event Details**
- Event Name (required)
- Description (optional)
- Date (required)
- Venue (dropdown, required)
- Event Type (full_day, morning_only, afternoon_only)
- Start Time (required)
- End Time (required)

**Step 3: Optional Settings**
- Check-in window (for half-day events)
  - Check-in Start Time
  - Check-in End Time
- Venue GPS coordinates
  - Latitude
  - Longitude

**Step 4: Submit**
- Click "Create Event"
- Backend validation
- Event saved to database
- Success notification
- Events list refreshes

### Event Statuses

**Upcoming:**
- Event date is in the future
- Not yet started
- Students can view in app
- Check-in not yet available

**Ongoing:**
- Event is currently happening
- Check-in is active
- Students can check in
- Real-time attendance tracking

**Completed:**
- Event has ended
- Check-in closed
- Attendance finalized
- Fines generated for absent students

**Cancelled:**
- Event was cancelled
- Check-in disabled
- Students notified
- No fines generated

---

## Student Management

### Student Registration

**Fields Required:**
- Student ID (unique, e.g., "10001")
- Email (unique)
- Password (min 8 characters)
- First Name
- Last Name
- Middle Name (optional)
- Course (e.g., "BSIT")
- Year Level (1-5)
- Semester

**Auto-Generated:**
- Barcode: `MBC2023-{student_id}`
- Status: active (default)

### Student Programs (Courses)

**Courses Available:**
1. BSIT - BS Information Technology
2. BSCS - BS Computer Science
3. BSIS - BS Information Systems
4. BSBA - BS Business Administration
5. BSA - BS Accountancy
6. BSED - BS Education
7. BEED - Bachelor of Elementary Education

### Face Enrollment

**Process:**
1. Student navigates to Profile
2. Taps "Enroll Face" button
3. Camera opens
4. Student captures photo
5. Face encoding generated (backend)
6. Face data stored in database
7. Can now use facial recognition check-in

---

## Configuration Files

### Backend (.env)
```env
APP_NAME="U-EventTrack"
APP_URL=https://ueventtrack.online

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=UE
DB_USERNAME=root
DB_PASSWORD=

SANCTUM_STATEFUL_DOMAINS=localhost,127.0.0.1
SESSION_LIFETIME=120
```

### Frontend (vite.config.js)
```javascript
export default defineConfig({
  plugins: [react()],
  server: {
    port: 3000,
    proxy: {
      '/api': {
        target: 'https://ueventtrack.online',
        changeOrigin: true,
      }
    }
  }
})
```

### Mobile (App.jsx)
```javascript
const API_URL = 'https://ueventtrack.online/api';
axios.defaults.timeout = 10000; // 10 seconds
```

---

## Known Limitations (Before Updates)

### Location Validation
- ⚠️ Location is captured but NOT enforced
- ⚠️ Students can check in from anywhere
- ⚠️ No rejection if outside venue
- ⚠️ `location_verified` field is informational only

### Monitoring
- ⚠️ No real-time monitoring dashboard
- ⚠️ Presence data exists but not easily viewable
- ⚠️ Admin cannot see live student locations
- ⚠️ No alerts for students leaving venue

### Venue Options
- ⚠️ 8 predefined venues (inflexible)
- ⚠️ Venues not specific to actual campus

### Barcode System
- ✓ Simple barcode format (EVENT-{id})
- ✓ No expiration
- ✓ No anti-cheat mechanisms
- ✓ Could be screenshot and shared

---

## System State Summary

### ✅ Working Features
- Student registration and authentication
- Admin authentication and dashboard
- Event CRUD operations
- Barcode-based check-in
- Face recognition check-in
- Attendance tracking
- Fines and discounts system
- Background location tracking
- Presence monitoring (data collection)
- Mobile app with full functionality

### ⚠️ Limitations
- Location captured but not enforced during check-in
- No live monitoring dashboard for admins
- Venue options not customized
- Simple barcode system (no anti-cheat)

### 🔧 Pending Improvements
- Enforce GPS location during check-in
- Add real-time monitoring dashboard
- Update venue options to match actual campus
- Add barcode security features

---

## File Structure

```
Ueventtrack_2/
├── backend/                  # Laravel Backend
│   ├── app/
│   │   ├── Http/
│   │   │   └── Controllers/
│   │   │       ├── AuthController.php
│   │   │       ├── EventController.php
│   │   │       ├── AttendanceController.php
│   │   │       ├── StudentController.php
│   │   │       ├── PresenceMonitoringController.php
│   │   │       └── ReportController.php
│   │   └── Models/
│   │       ├── User.php
│   │       ├── Student.php
│   │       ├── Event.php
│   │       ├── Attendance.php
│   │       ├── PresenceMonitoring.php
│   │       ├── Fine.php
│   │       └── Semester.php
│   ├── database/
│   │   └── migrations/
│   └── routes/
│       └── api.php
│
├── frontend/                 # React Frontend
│   ├── src/
│   │   ├── api/
│   │   ├── components/
│   │   ├── pages/
│   │   └── App.jsx
│   └── package.json
│
└── USG_app/                  # React Native Mobile
    ├── src/
    │   ├── components/
    │   └── screens/
    ├── App.jsx
    └── package.json
```

---

## Deployment Information

### Backend
- Server: Production server
- URL: https://ueventtrack.online/api
- Database: MySQL (remote)
- PHP: 8.1+
- Laravel: 10.x

### Frontend
- Build: `npm run build`
- Deploy: Static hosting
- URL: https://ueventtrack.online

### Mobile App
- Platform: Android APK
- Build: Expo EAS Build
- Distribution: Direct APK download
- Min Android: 5.0 (API 21)

---

**Document End**  
**System Version:** v2.0.0 (Pre-Monitoring Updates)  
**Last Updated:** December 2, 2026
