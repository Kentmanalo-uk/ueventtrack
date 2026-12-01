# Database Seeders - U-EventTrack

## Available Seeders

### 1. StudentsSeeder
Seeds 150 realistic student records with Filipino names and MinSU courses.

**Features:**
- ✅ 150 student records
- ✅ Realistic Filipino first and last names
- ✅ **50+ programs across 10 colleges** at MinSU-Bongabong
- ✅ Year levels 1-4
- ✅ Student IDs in format: YYYY-XXXXX
- ✅ MinSU email addresses (@minsu.edu.ph)
- ✅ Barcodes generated from student IDs
- ✅ 90% active, 10% inactive students
- ✅ 5% archived students
- ✅ Realistic creation dates (within last 2 years)
- ✅ Default password: `password123`

---

## How to Run Seeders

### Run All Seeders
```bash
cd backend
php artisan db:seed
```

### Run Specific Seeder
```bash
# Run only students seeder
php artisan db:seed --class=StudentsSeeder

# Run only users seeder
php artisan db:seed --class=UserSeeder
```

### Fresh Migration + Seed
```bash
# WARNING: This will delete all data and reseed
php artisan migrate:fresh --seed
```

### Refresh Specific Table
```bash
# Truncate students table and reseed
php artisan db:seed --class=StudentsSeeder --force
```

---

## Sample Data Generated

### Student Record Example
```php
[
    'student_id' => '2024-00001',
    'first_name' => 'John',
    'last_name' => 'Reyes',
    'email' => 'john.reyes001@minsu.edu.ph',
    'course' => 'BSIT',
    'year_level' => 2,
    'barcode' => '202400001',
    'status' => 'active',
    'archived' => false,
    'password' => Hash::make('password123'),
]
```

### Programs Included (50+ Programs across 10 Colleges)

#### 1. College of Teacher Education (CTE)
- BSED-English, BSED-Math, BSED-Science, BSED-Filipino, BSED-Social Studies
- BEED (Elementary Education)
- BPEd (Physical Education)

#### 2. College of Agriculture (CA)
- BSA (Agriculture)
- BSAB (Agribusiness)
- BSF (Forestry)
- BSFT (Food Technology)

#### 3. College of Arts and Sciences (CAS)
- BS Biology, BS Chemistry, BS Mathematics, BS Physics
- AB English, AB Filipino, AB Political Science, AB Psychology

#### 4. College of Engineering and Technology (CET)
- BSIT (Information Technology)
- BSCS (Computer Science)
- BSCpE (Computer Engineering)
- BSEE (Electrical Engineering)
- BSCE (Civil Engineering)
- BSArch (Architecture)

#### 5. College of Business and Management (CBM)
- BSBA-FM (Financial Management)
- BSBA-HRM (Human Resource Management)
- BSBA-MM (Marketing Management)
- BSBA-OM (Operations Management)
- BSA-Accountancy
- BSAIS (Accounting Information Systems)

#### 6. College of Hospitality and Tourism Management (CHTM)
- BSHM (Hospitality Management)
- BSTM (Tourism Management)
- BSHRM (Hotel and Restaurant Management)

#### 7. College of Nursing (CN)
- BSN (Nursing)
- BSM (Midwifery)

#### 8. College of Criminology (CC)
- BSCrim (Criminology)
- BSForensic (Forensic Science)

#### 9. College of Fisheries (CF)
- BSFi (Fisheries)
- BSFi-Aquaculture

#### 10. College of Veterinary Medicine (CVM)
- DVM (Doctor of Veterinary Medicine)
- BS Animal Science

#### 11. College of Industrial Technology (CIT)
- BIT-Automotive
- BIT-Electrical
- BIT-Electronics
- BIT-Mechanical

### Student ID Format
- Format: `YYYY-XXXXX`
- Example: `2024-00001`, `2023-00050`, `2022-00100`
- Year range: Current year to 4 years back

### Email Format
- Format: `firstname.lastnameXXX@minsu.edu.ph`
- Example: `john.reyes001@minsu.edu.ph`
- Uses last 3 digits of student ID

### Barcode Format
- Format: Student ID without dash
- Example: `202400001`, `202300050`, `202200100`

---

## Data Distribution

| Metric | Count | Percentage |
|--------|-------|------------|
| **Total Students** | 150 | 100% |
| **Active** | ~135 | 90% |
| **Inactive** | ~15 | 10% |
| **Archived** | ~8 | 5% |
| **Year 1** | ~38 | 25% |
| **Year 2** | ~38 | 25% |
| **Year 3** | ~37 | 25% |
| **Year 4** | ~37 | 25% |

---

## Login Credentials

### Students
- **Email**: Any seeded email (e.g., `john.reyes001@minsu.edu.ph`)
- **Password**: `password123`

### Admin (from UserSeeder)
- **Email**: Check `UserSeeder.php` for admin credentials

---

## Customization

### Change Number of Students
Edit `StudentsSeeder.php`:
```php
// Line ~102
for ($i = 1; $i <= 150; $i++) {
    // Change 150 to desired number
}
```

### Add More Programs
Edit `StudentsSeeder.php`:
```php
// Line ~17
$programs = [
    'BSIT',
    'BSCS',
    'YOUR_NEW_PROGRAM', // Add here
];
```

### Add More Names
Edit `StudentsSeeder.php`:
```php
// Line ~26 - Add first names
$firstNames = [
    'John', 'Mark', 'Paul',
    'YourNewName', // Add here
];

// Line ~40 - Add last names
$lastNames = [
    'Reyes', 'Santos', 'Cruz',
    'YourNewLastName', // Add here
];
```

### Change Default Password
Edit `StudentsSeeder.php`:
```php
// Line ~96
$password = Hash::make('password123'); // Change here
```

---

## Troubleshooting

### Error: "Duplicate entry for student_id"
**Solution**: Clear students table first
```bash
php artisan db:seed:refresh --class=StudentsSeeder
# Or
php artisan migrate:fresh --seed
```

### Error: "Class 'StudentsSeeder' not found"
**Solution**: Run composer autoload
```bash
composer dump-autoload
php artisan db:seed --class=StudentsSeeder
```

### Error: "Table 'students' doesn't exist"
**Solution**: Run migrations first
```bash
php artisan migrate
php artisan db:seed --class=StudentsSeeder
```

### Seeder Runs Too Slow
**Solution**: Already optimized with chunk insertion (50 records per chunk)
```php
// StudentsSeeder.php already uses:
$chunks = array_chunk($students, 50);
```

---

## Testing After Seeding

### Check Student Count
```bash
php artisan tinker
>>> \App\Models\Student::count();
# Should return 150
```

### Check Active Students
```bash
php artisan tinker
>>> \App\Models\Student::where('status', 'active')->count();
# Should return ~135
```

### Check Programs Distribution
```bash
php artisan tinker
>>> \App\Models\Student::select('course', \DB::raw('count(*) as total'))
    ->groupBy('course')
    ->orderBy('total', 'desc')
    ->get();
```

### Test Student Login
1. Get any student email: `john.reyes001@minsu.edu.ph`
2. Password: `password123`
3. Try logging in via mobile app or web interface

---

## Production Considerations

⚠️ **DO NOT run seeders in production!**

Seeders are for development/testing only. For production:
1. Use proper student enrollment forms
2. Import from CSV/Excel if needed
3. Use proper data validation
4. Enable email verification
5. Force password change on first login

---

## Related Files
- **Migration**: `database/migrations/2026_03_19_100001_create_students_table.php`
- **Model**: `app/Models/Student.php`
- **Seeder**: `database/seeders/StudentsSeeder.php`
- **Main Seeder**: `database/seeders/DatabaseSeeder.php`

---

**Created**: December 2026  
**Version**: 1.0.0  
**Author**: U-EventTrack Development Team
