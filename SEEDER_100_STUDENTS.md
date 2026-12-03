# 🌱 Database Seeder - 100 Students

## 🚀 Quick Start

```bash
cd backend
php artisan db:seed
```

---

## 📊 What Gets Created

| Type | Count | Details |
|------|-------|---------|
| **Admin** | 1 | System administrator only |
| **Students** | 100 | All with @gmail.com, distributed across 9 courses |
| **Events** | 5 | Including USG Meeting for Acquaintance |
| **Attendance** | ~60 | Mix of present and late records |

---

## 🔐 Login Credentials

### Admin Dashboard
```
Email: admin@ueventtrack.online
Password: admin123
```

### Students (Mobile App)
```
Email: (see generated emails in database)
Password: password123
```

**Note:** Student emails follow pattern: `firstname.lastnameXX@gmail.com`

---

## 👥 Course Distribution (100 Students)

| Course | Count | Full Name |
|--------|-------|-----------|
| **BSIT** | 15 | Information Technology |
| **BSCpE** | 12 | Computer Engineering |
| **BSHM** | 11 | Hotel Management |
| **BSPolSci** | 10 | Political Science |
| **BSCrim** | 11 | Criminology |
| **BSEd** | 10 | Education |
| **BSTM** | 10 | Tourism Management |
| **BSEntrep** | 10 | Entrepreneurship |
| **BSFI** | 11 | Financial Management |
| **TOTAL** | **100** | |

---

## 🎓 Year Level Distribution

- **1st Year:** 25 students
- **2nd Year:** 25 students
- **3rd Year:** 25 students
- **4th Year:** 25 students

---

## 📋 Attendance Records Created

For the **USG Meeting for Acquaintance** event:

| Status | Count | Details |
|--------|-------|---------|
| **Present** | ~42 | Checked in on time (before event start) |
| **Late** | ~18 | Checked in 5-30 minutes late |
| **Absent** | ~40 | Did not check in |

**Verification Methods:**
- Barcode scanning
- Facial recognition
- Manual entry

**GPS Validation:**
- All attendance records have GPS coordinates
- Coordinates are within venue radius
- Location verified: Yes

---

## 🎯 Main Event: USG Meeting for Acquaintance

**Details:**
- **Date:** 3 days from seeding date
- **Time:** 2:00 PM - 5:00 PM
- **Venue:** Main Gymnasium - MinSU Bongabong Campus
- **Check-in Window:** 1:30 PM - 2:30 PM
- **GPS Required:** Yes (100m radius)
- **Status:** Upcoming
- **Barcode:** EVENT-1

---

## 🔄 How to Run

### Method 1: Seed All Data (Recommended)
```bash
php artisan db:seed
```

This will seed:
1. ✅ Admin user
2. ✅ 100 students
3. ✅ 5 events
4. ✅ ~60 attendance records

### Method 2: Fresh Migration + Seed
⚠️ **Warning: Deletes all existing data!**
```bash
php artisan migrate:fresh --seed
```

### Method 3: Seed Individually
```bash
# Admin only
php artisan db:seed --class=UserSeeder

# Students only
php artisan db:seed --class=StudentSeeder

# Events only
php artisan db:seed --class=EventSeeder

# Attendance only (run after students & events)
php artisan db:seed --class=AttendanceSeeder
```

---

## ✅ Verification

### Check Student Count
```sql
SELECT COUNT(*) FROM students WHERE status = 'active';
-- Should return: 100
```

### Check Course Distribution
```sql
SELECT course, COUNT(*) as count 
FROM students 
GROUP BY course 
ORDER BY count DESC;
```

### Check Attendance Records
```sql
SELECT status, COUNT(*) as count 
FROM attendances 
GROUP BY status;
-- Should show: present (~42), late (~18)
```

### View Sample Students
```sql
SELECT student_id, first_name, last_name, email, course, year_level 
FROM students 
LIMIT 10;
```

---

## 📊 Expected Dashboard Statistics

After seeding, your dashboard should show:

| Metric | Value |
|--------|-------|
| Total Students | 100 |
| Total Events | 5 |
| Total Attendance | ~60 |
| Present | ~42 |
| Late | ~18 |
| Absent | ~40 |
| Attendance Rate | ~70% |

---

## 🧪 Testing After Seeding

### 1. Test Admin Login
```bash
# Start backend
php artisan serve

# Start frontend
cd frontend && npm run dev
```

Visit: `http://localhost:5173`
- Login: admin@ueventtrack.online / admin123
- Check dashboard shows 100 students
- Check 5 events listed
- Check attendance statistics

### 2. Test Student Login (Mobile)
```bash
cd USG_app
npm start
```

- Login with any student email
- Password: password123
- Check events list loads
- Check student dashboard

### 3. View Attendance Data
- Navigate to Attendance page
- Should see ~60 records
- Filter by status: Present, Late
- Check student names and timestamps

---

## 📝 Sample Student Emails

Since emails are generated dynamically, here's how to find them:

```sql
SELECT email FROM students LIMIT 10;
```

**Email Pattern:**
- `firstname.lastnameXX@gmail.com`
- Example: `juan.delacruz1@gmail.com`

**All use password:** `password123`

---

## 🎨 Features of Generated Data

### Students
✅ Realistic Filipino names  
✅ Unique Gmail addresses  
✅ Distributed across 9 courses  
✅ Balanced year levels (1-4)  
✅ All active status  
✅ Unique student IDs  
✅ Barcodes generated  

### Attendance Records
✅ Realistic check-in times  
✅ 70% present rate (realistic)  
✅ 30% of attendees are late  
✅ GPS coordinates near venue  
✅ Location verified  
✅ Mixed verification methods  
✅ No duplicates  

### Events
✅ USG Meeting for Acquaintance (main)  
✅ 4 additional varied events  
✅ Different event types  
✅ GPS coordinates configured  
✅ Check-in windows set  

---

## 🔧 Customization

### Change Student Count
Edit `StudentSeeder.php`:
```php
$courses = [
    'BSIT' => 20,  // Increase to 20
    'BSCpE' => 15, // etc.
    // Adjust to reach desired total
];
```

### Change Attendance Percentage
Edit `AttendanceSeeder.php`:
```php
// Change from 60 to desired number
$attendingStudents = $students->random(min(80, $students->count()));
```

### Change Late Percentage
Edit `AttendanceSeeder.php`:
```php
// Every 3 out of 10 is late (30%)
// Change to: ($index % 10) < 5 for 50% late
$isLate = ($index % 10) < 3;
```

---

## ⚠️ Important Notes

### No Officers Created
- Only 1 admin user is created
- No USG officers in this seeder
- If you need officers, create them manually in admin dashboard

### Random Attendance
- Each time you run AttendanceSeeder, different students will be marked present/late
- This is intentional for realistic testing
- Run `php artisan migrate:fresh --seed` to reset

### Email Uniqueness
- Emails include student number to ensure uniqueness
- Format: `firstname.lastnameXX@gmail.com`
- XX is the student number (1-100)

---

## 🎉 Summary

After running `php artisan db:seed`, you will have:

✅ **1 Admin Account** ready to manage system  
✅ **100 Students** with Gmail addresses across 9 courses  
✅ **5 Events** including USG Meeting for Acquaintance  
✅ **~60 Attendance Records** with present and late statuses  
✅ **Dynamic Dashboard** with real statistics  
✅ **Ready for Testing** - Login and explore!  

---

**Run Command:**
```bash
php artisan db:seed
```

**Expected Time:** ~10-15 seconds

**Status:** ✅ Ready to Seed

---

**Created:** January 2026  
**U-EVENTTRACK v2.0**  
**100 Students Edition**
