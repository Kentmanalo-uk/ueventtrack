# Database Seeder Guide - U-EVENTTRACK v2.0

## 📋 Overview

This guide explains how to populate your database with sample data including students with Gmail addresses and the "USG Meeting for Acquaintance" event.

---

## 📊 What Will Be Seeded

### 1. Admin & Officers (6 users)
- **System Administrator**
  - Email: `admin@ueventtrack.online`
  - Password: `admin123`
  - Role: Admin

- **USG Officers** (5 users)
  - President: `president@gmail.com`
  - Vice President: `vicepresident@gmail.com`
  - Secretary: `secretary@gmail.com`
  - Treasurer: `treasurer@gmail.com`
  - Auditor: `auditor@gmail.com`
  - Password: `password123` (all officers)

### 2. Students (30 students with Gmail)

**All students use password:** `password123`

#### Distribution by Course:
- **BSIT** (Information Technology): 6 students
- **BSCpE** (Computer Engineering): 5 students
- **BSHM** (Hotel Management): 4 students
- **BSPolSci** (Political Science): 3 students
- **BSCrim** (Criminology): 3 students
- **BSEd** (Education): 2 students
- **BSTM** (Tourism Management): 2 students
- **BSEntrep** (Entrepreneurship): 2 students
- **BSFI** (Financial Management): 3 students

#### Complete Student List:

**BSIT (6 students)**
| Student ID | Name | Email | Year |
|------------|------|-------|------|
| 2021-00001 | Juan Dela Cruz | juan.delacruz@gmail.com | 4 |
| 2021-00002 | Maria Santos | maria.santos@gmail.com | 4 |
| 2022-00003 | Pedro Reyes | pedro.reyes@gmail.com | 3 |
| 2023-00004 | Ana Garcia | ana.garcia@gmail.com | 2 |
| 2024-00005 | Jose Cruz | jose.cruz@gmail.com | 1 |
| 2024-00028 | Melissa Fernandez | melissa.fernandez@gmail.com | 1 |

**BSCpE (5 students)**
| Student ID | Name | Email | Year |
|------------|------|-------|------|
| 2021-00006 | Rosa Mendoza | rosa.mendoza@gmail.com | 4 |
| 2022-00007 | Miguel Torres | miguel.torres@gmail.com | 3 |
| 2023-00008 | Sofia Ramos | sofia.ramos@gmail.com | 2 |
| 2024-00009 | Carlos Flores | carlos.flores@gmail.com | 1 |
| 2024-00029 | Daniel Aquino | daniel.aquino@gmail.com | 1 |

**BSHM (4 students)**
| Student ID | Name | Email | Year |
|------------|------|-------|------|
| 2022-00010 | Isabel Gomez | isabel.gomez@gmail.com | 3 |
| 2023-00011 | Rafael Morales | rafael.morales@gmail.com | 2 |
| 2024-00012 | Elena Castillo | elena.castillo@gmail.com | 1 |
| 2024-00030 | Angelica Bautista | angelica.bautista@gmail.com | 1 |

**BSPolSci (3 students)**
| Student ID | Name | Email | Year |
|------------|------|-------|------|
| 2022-00013 | Luis Hernandez | luis.hernandez@gmail.com | 3 |
| 2023-00014 | Carmen Lopez | carmen.lopez@gmail.com | 2 |
| 2024-00015 | Ricardo Perez | ricardo.perez@gmail.com | 1 |

**BSCrim (3 students)**
| Student ID | Name | Email | Year |
|------------|------|-------|------|
| 2022-00016 | Gloria Rivera | gloria.rivera@gmail.com | 3 |
| 2023-00017 | Manuel Diaz | manuel.diaz@gmail.com | 2 |
| 2024-00018 | Patricia Jimenez | patricia.jimenez@gmail.com | 1 |

**BSEd (2 students)**
| Student ID | Name | Email | Year |
|------------|------|-------|------|
| 2022-00019 | Fernando Navarro | fernando.navarro@gmail.com | 3 |
| 2023-00020 | Laura Vazquez | laura.vazquez@gmail.com | 2 |

**BSTM (2 students)**
| Student ID | Name | Email | Year |
|------------|------|-------|------|
| 2023-00021 | Gabriel Ortiz | gabriel.ortiz@gmail.com | 2 |
| 2024-00022 | Lucia Ruiz | lucia.ruiz@gmail.com | 1 |

**BSEntrep (2 students)**
| Student ID | Name | Email | Year |
|------------|------|-------|------|
| 2023-00023 | Antonio Mendez | antonio.mendez@gmail.com | 2 |
| 2024-00024 | Diana Castro | diana.castro@gmail.com | 1 |

**BSFI (3 students)**
| Student ID | Name | Email | Year |
|------------|------|-------|------|
| 2023-00025 | Enrique Ramirez | enrique.ramirez@gmail.com | 2 |
| 2024-00026 | Beatriz Santiago | beatriz.santiago@gmail.com | 1 |
| 2024-00027 | Roberto Cruz | roberto.cruz@gmail.com | 1 |

### 3. Events (5 events)

#### Main Event: USG Meeting for Acquaintance 🎯
- **Date:** 3 days from seeding date
- **Time:** 2:00 PM - 5:00 PM
- **Venue:** Main Gymnasium - MinSU Bongabong Campus
- **Type:** Full Day
- **Check-in Window:** 1:30 PM - 2:30 PM
- **GPS Required:** Yes (100m radius)
- **Description:** Welcome and acquaintance party for all students. Mandatory attendance.

#### Additional Events:
1. **Campus Leadership Summit**
   - Date: 10 days from now
   - Time: 8:00 AM - 12:00 PM
   - Type: Morning Only
   - Venue: Conference Room A

2. **General Assembly - First Semester**
   - Date: 15 days from now
   - Time: 1:00 PM - 4:00 PM
   - Type: Afternoon Only
   - Venue: Main Auditorium

3. **Sports Fest Opening Ceremony**
   - Date: 20 days from now
   - Time: 7:00 AM - 5:00 PM
   - Type: Full Day
   - Venue: Sports Complex

4. **Tree Planting Activity**
   - Date: 25 days from now
   - Time: 6:00 AM - 12:00 PM
   - Type: Morning Only
   - Venue: Mt. Bongabong Base

---

## 🚀 How to Run Seeders

### Method 1: Seed Everything (Recommended)
```bash
cd backend
php artisan db:seed
```

This will run all seeders in order:
1. UserSeeder (Admin & Officers)
2. StudentSeeder (25 Students)
3. EventSeeder (5 Events)

### Method 2: Seed Individual Seeders
```bash
# Seed only users
php artisan db:seed --class=UserSeeder

# Seed only students
php artisan db:seed --class=StudentSeeder

# Seed only events
php artisan db:seed --class=EventSeeder
```

### Method 3: Fresh Migration + Seed
⚠️ **Warning:** This will delete all existing data!
```bash
php artisan migrate:fresh --seed
```

---

## 🧪 Testing After Seeding

### Test 1: Admin Login
1. Go to admin dashboard: `http://localhost:5173`
2. Login with:
   - Email: `admin@ueventtrack.online`
   - Password: `admin123`
3. Check dashboard shows 25 students, 5 events

### Test 2: Student Login (Mobile/Web)
1. Mobile app or student portal
2. Login with any student email (e.g., `juan.delacruz@gmail.com`)
3. Password: `password123`
4. Check student dashboard loads

### Test 3: View Events
1. Navigate to Events page
2. Should see 5 events
3. Main event: "USG Meeting for Acquaintance"
4. Check event details and barcode

### Test 4: Check Students List
1. Navigate to Students page
2. Should see 25 students
3. Filter by course (BSIT, BSCS, etc.)
4. Search by name or ID

---

## 📊 Database Verification Queries

### Check Seeded Data
```sql
-- Count admin/officers
SELECT COUNT(*) FROM users WHERE role IN ('admin', 'officer');
-- Should return: 6

-- Count students
SELECT COUNT(*) FROM students WHERE status = 'active';
-- Should return: 25

-- Count events
SELECT COUNT(*) FROM events;
-- Should return: 5

-- View USG Meeting event
SELECT * FROM events WHERE event_name LIKE '%USG Meeting%';

-- View all students with Gmail
SELECT student_id, first_name, last_name, email, course, year_level 
FROM students 
ORDER BY course, year_level DESC;

-- View all events with dates
SELECT id, event_name, event_date, start_time, venue, status 
FROM events 
ORDER BY event_date;
```

---

## 🔄 Re-seeding

If you want to re-seed data:

### Option 1: Clear and Re-seed (Preserves structure)
```bash
# Truncate tables (be careful!)
php artisan db:seed --class=DatabaseSeeder
```

### Option 2: Fresh Start
```bash
# Delete everything and start fresh
php artisan migrate:fresh --seed
```

---

## 📝 Customizing Seeders

### Change Student Data
Edit: `backend/database/seeders/StudentSeeder.php`

Example: Add more students
```php
[
    'student_id' => '2024-00026',
    'first_name' => 'Your',
    'last_name' => 'Name',
    'email' => 'your.name@gmail.com',
    'course' => 'BSIT',
    'year_level' => 1,
    'password' => Hash::make('password123'),
    'barcode' => 'STU-2024-00026',
    'status' => 'active',
    'archived' => false,
],
```

### Change Event Date/Time
Edit: `backend/database/seeders/EventSeeder.php`

Example: Change USG Meeting date
```php
'event_date' => Carbon::now()->addDays(7), // Change to 7 days from now
'start_time' => '09:00:00', // Change to 9:00 AM
```

### Change Venue GPS Coordinates
Edit: `backend/database/seeders/EventSeeder.php`

```php
'venue_lat' => 12.4523,  // Your actual latitude
'venue_lng' => 121.4321, // Your actual longitude
'venue_radius' => 100,   // Radius in meters
```

**To find coordinates:**
1. Go to Google Maps
2. Right-click on venue location
3. Click on coordinates to copy
4. Paste into seeder

---

## ⚠️ Important Notes

### Password Security
- **Development only:** All users have simple passwords
- **Production:** Change passwords before deploying
- Use strong, unique passwords for admin accounts

### Email Addresses
- All students have `@gmail.com` emails
- These are sample emails, not real accounts
- For production, use actual student institutional emails

### GPS Coordinates
- Sample coordinates provided are examples
- **Update with actual venue coordinates** before production use
- Test GPS validation with real device at actual venue

### Event Dates
- Events are scheduled relative to seeding date
- Main event: 3 days from now
- Adjust dates as needed for your schedule

---

## 🎓 Use Cases for Seeded Data

### 1. Testing Check-in System
- Use any student from the list
- Scan barcode for "USG Meeting for Acquaintance"
- Test GPS validation if at venue

### 2. Testing Dashboard
- Login as admin
- View real-time statistics
- Charts should show data once attendance records exist

### 3. Testing Mobile App
- Login with student credentials
- View upcoming events
- Scan event barcodes

### 4. Testing Fine System
- Create manual fines for students
- Test payment/waiving functionality
- Apply semester discounts

---

## 🔧 Troubleshooting

### Error: "Class UserSeeder not found"
**Solution:**
```bash
composer dump-autoload
php artisan db:seed
```

### Error: "No admin user found"
**Solution:** Run UserSeeder first
```bash
php artisan db:seed --class=UserSeeder
php artisan db:seed --class=EventSeeder
```

### Error: "Duplicate entry"
**Solution:** Database already seeded
```bash
# Clear and re-seed
php artisan migrate:fresh --seed
```

### Students don't appear in admin dashboard
**Solution:** Check status and archived flags
```sql
UPDATE students SET status = 'active', archived = 0 WHERE archived = 1;
```

---

## 📚 Summary

**Created Files:**
1. `backend/database/seeders/UserSeeder.php` - Admin & Officers
2. `backend/database/seeders/StudentSeeder.php` - 25 Students with Gmail
3. `backend/database/seeders/EventSeeder.php` - 5 Events including USG Meeting
4. `backend/database/seeders/DatabaseSeeder.php` - Main seeder

**Run Command:**
```bash
php artisan db:seed
```

**Result:**
- ✅ 6 Admin/Officer accounts
- ✅ 25 Student accounts (all Gmail)
- ✅ 5 Events (USG Meeting + 4 more)
- ✅ All with realistic data
- ✅ Ready for testing

---

**Last Updated:** January 2026  
**U-EVENTTRACK v2.0**  
**Status:** ✅ Seeders Ready
