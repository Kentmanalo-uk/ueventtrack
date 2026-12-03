# Fix Production Fines Page - Quick Guide

## 🎯 Problem
The fines page at **ueventtrack.online/fines** shows ₱0.00 because:
1. Backend changes to filter only "late" violations haven't been deployed
2. Fines haven't been generated for existing late attendances

## ✅ Solution (2 Steps)

### Step 1: Deploy Backend Changes

SSH into your production server and run:

```bash
# Navigate to your project
cd /path/to/ueventtrack

# Pull latest code
git pull origin main

# Update backend
cd backend
composer install --no-dev --optimize-autoloader
php artisan config:clear
php artisan cache:clear
php artisan route:clear
php artisan view:clear

# Update frontend
cd ../frontend
npm install
npm run build

# Restart web server
sudo systemctl restart apache2
# OR
sudo systemctl restart nginx
# OR if using PM2
pm2 restart all
```

### Step 2: Generate Fines for Existing Late Attendances

Upload the `backend/generate_late_fines.php` script to your production server, then run:

```bash
cd /path/to/ueventtrack/backend
php generate_late_fines.php
```

This will:
- Find all students with "late" status in attendance
- Create ₱25.00 fine for each late attendance
- Skip duplicates if fines already exist
- Display summary of created fines

---

## 📋 Alternative: Manual Upload via FTP/SFTP

If you prefer, you can upload these files manually:

**Files to upload:**

1. **`backend/app/Http/Controllers/FineController.php`**
   - Upload to: `/public_html/backend/app/Http/Controllers/`

2. **`backend/app/Http/Controllers/AttendanceController.php`**
   - Upload to: `/public_html/backend/app/Http/Controllers/`

3. **`backend/app/Http/Controllers/AuthController.php`**
   - Upload to: `/public_html/backend/app/Http/Controllers/`

4. **`backend/generate_late_fines.php`** (script to generate fines)
   - Upload to: `/public_html/backend/`

5. **`frontend/src/pages/FinesPage.jsx`**
   - Upload to: `/public_html/frontend/src/pages/`
   - Then rebuild frontend: `npm run build`

**After uploading:**
```bash
cd /public_html/backend
php artisan config:clear
php artisan cache:clear
php generate_late_fines.php
```

---

## 🧪 Expected Results

After completing both steps:

### Fines Page Statistics:
- **Unpaid Fines**: Will show actual unpaid amounts
- **Paid Fines**: Will show actual paid amounts  
- **Waived Fines**: Will show actual waived amounts

### Fines Table:
- Will display all late students from attendance logs
- Each late student will have a ₱25.00 fine
- Status: "unpaid" (by default)

### Example from your screenshot:
- **Dhon Antonio Mercado** (BSPOLSCI) - Late on 12/2/2026 → ₱25.00 fine
- **Kule Magsino** (BSIT) - Late on 12/2/2026 → ₱25.00 fine
- **Kule Magsino** (BSIT) - Late on 11/26/2026 → ₱25.00 fine
- **Juan Dela Cruz** (BSIT) - Late on 11/25/2026 → ₱25.00 fine

---

## 🔍 Verify Deployment

1. Navigate to: `https://ueventtrack.online/fines`
2. Check statistics cards show real amounts (not ₱0.00)
3. Check table shows late students with fines
4. Filter by college/program should work
5. Mark paid/waive buttons should work

---

## 🚨 If Issues Persist

### Check Laravel Logs:
```bash
tail -f /path/to/ueventtrack/backend/storage/logs/laravel.log
```

### Test API Directly:
```bash
# Get your auth token from browser (F12 > Application > Local Storage > token)
curl https://ueventtrack.online/api/fines/statistics \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Accept: application/json"
```

### Check Database:
```bash
cd /path/to/ueventtrack/backend
php artisan tinker

# Check if late fines exist
\App\Models\Fine::where('violation_type', 'late')->count();

# Check total unpaid
\App\Models\Fine::where('violation_type', 'late')
  ->where('payment_status', 'unpaid')
  ->sum('amount');
```

---

## 📝 Summary

**Two required actions:**
1. ✅ Deploy backend code changes (FineController, AttendanceController, AuthController)
2. ✅ Run `generate_late_fines.php` script on production server

After these steps, the fines page will correctly display all late students and their fines! 🎉
