# Quick Export Guide for ueventtrack.online

## ⚡ Fastest Method: phpMyAdmin Export

### Step-by-Step:

1. **Open phpMyAdmin**
   - Go to: http://localhost/phpmyadmin
   - Or click "phpMyAdmin" in XAMPP/Laragon control panel

2. **Select Database "UE"**
   - Click "UE" in the left sidebar

3. **Export**
   - Click "Export" tab at top
   - Choose "Quick" method
   - Format: SQL
   - Click "Go" button
   - File will download: `UE.sql` or `ueventtrack.sql`

4. **Rename File (Optional)**
   - Rename to: `ueventtrack_backup_2026-12-03.sql`

---

## 📤 Upload to ueventtrack.online

### Method A: cPanel File Manager

1. **Login to cPanel**
   - URL: https://ueventtrack.online/cpanel
   - Or https://ueventtrack.online:2083

2. **Upload SQL File**
   - Open "File Manager"
   - Navigate to home directory
   - Click "Upload"
   - Select your `.sql` file
   - Wait for upload to complete

3. **Import via phpMyAdmin**
   - In cPanel, click "phpMyAdmin"
   - Select your database (usually named after your domain)
   - Click "Import" tab
   - Choose the uploaded `.sql` file
   - Click "Go"
   - Wait for import (may take 1-2 minutes)

### Method B: Direct phpMyAdmin Import

1. **Login to Production phpMyAdmin**
   - URL: https://ueventtrack.online/phpmyadmin
   - Login with your hosting credentials

2. **Select Database**
   - Click on your production database name

3. **Import**
   - Click "Import" tab
   - Click "Choose File"
   - Select the `.sql` file from your computer
   - Click "Go"
   - Wait for import

---

## ✅ Verify After Import

1. **Check Tables**
   - In phpMyAdmin, expand your database
   - Should see these tables:
     - users (1 record)
     - students (100 records)
     - events (5 records)
     - attendances (~300 records)
     - fines (156 records)
     - academic_years, announcements, attendances, audit_logs, etc.

2. **Test Login**
   - Go to: https://ueventtrack.online/login
   - Email: admin@minsu.edu.ph
   - Password: admin123
   - Should see dashboard with stats

3. **Check Dashboard Stats**
   - Total Students: 100
   - Total Events: 5
   - Total Fines: 156 (₱5,925.00)

---

## 🔧 If File is Too Large

If phpMyAdmin shows "File too large" error:

### Solution 1: Split Export

1. **In phpMyAdmin (Local)**
   - Export tab
   - Choose "Custom" method
   - Under "Output", select "Save output to a file"
   - Check "Create a new database"
   - Click "Go"

2. **Export Tables Individually**
   ```
   Export: users, students (small tables) → file1.sql
   Export: events, attendances (medium) → file2.sql  
   Export: fines, audit_logs (medium) → file3.sql
   ```

3. **Import in Order**
   - Import file1.sql first
   - Then file2.sql
   - Then file3.sql

### Solution 2: Compress File

1. **Compress SQL file**
   - Right-click `.sql` file
   - Send to > Compressed (zipped) folder
   - Or use 7-Zip / WinRAR

2. **Import Compressed**
   - phpMyAdmin supports `.sql.gz` and `.sql.zip`
   - Select compressed file directly in Import

---

## 📋 What Gets Exported

Your database includes:

### Users (1)
- Admin: admin@minsu.edu.ph / admin123

### Students (100)
- Courses: BSIT, BSCpE, BSHM, BSPolSci, BSCrim, BSEd, BSTM, BSEntrep, BSFI
- Year Levels: 1st, 2nd, 3rd, 4th
- All with Gmail addresses
- Password: password123

### Events (5)
1. USG Meeting for Acquaintance (Dec 06) - All Programs - 60 attendees
2. Campus Leadership Summit (Dec 13) - All Programs - 60 attendees
3. General Assembly (Dec 18) - All Programs - 60 attendees
4. Sports Fest Opening (Dec 23) - All Programs - 60 attendees
5. Tree Planting Activity (Dec 28) - BSEd - 8 attendees

### Attendances (~300)
- Present/Late status
- Check-in times
- GPS coordinates
- Verification methods (barcode/facial/manual)

### Fines (156)
- Total: ₱5,925.00
- Paid: ₱1,425.00
- Unpaid: ₱4,000.00
- Waived: 15 fines

---

## 🚨 Important Notes

1. **Backup Production First**
   - Before importing, export existing production database
   - Save as backup (in case you need to rollback)

2. **Check Database Name**
   - Your production DB name might be different
   - Update SQL file if needed (search "USE `UE`;" and replace)

3. **Update .env on Production**
   ```env
   DB_DATABASE=your_production_db_name
   DB_USERNAME=your_production_db_user
   DB_PASSWORD=your_production_db_password
   ```

4. **Clear Cache After Import**
   ```bash
   php artisan config:cache
   php artisan route:cache
   php artisan cache:clear
   ```

---

## 🆘 Troubleshooting

### "No database selected"
- **Fix:** In phpMyAdmin, click on your database name first, then import

### "Table already exists"
- **Fix:** Drop all tables first, or add `DROP TABLE IF EXISTS` to SQL file

### "Foreign key constraint fails"
- **Fix:** Add at top of SQL file:
  ```sql
  SET FOREIGN_KEY_CHECKS = 0;
  ```
  Add at end:
  ```sql
  SET FOREIGN_KEY_CHECKS = 1;
  ```

### "Max execution time exceeded"
- **Fix:** 
  1. Use smaller file chunks
  2. Or ask hosting to increase `max_execution_time`

### "Upload size exceeds limit"
- **Fix:**
  1. Compress file (zip/gzip)
  2. Use FTP to upload, then import via SSH
  3. Or ask hosting to increase `upload_max_filesize`

---

## 📞 Need Help?

If you encounter issues:
1. Check file size (should be < 10MB for most hosting)
2. Try compressed version (.sql.gz)
3. Contact your hosting support for import limits
4. Alternative: Use SSH if available (faster for large files)

---

## ⏱️ Estimated Time

- Export: 30 seconds
- Upload: 1-2 minutes (depending on connection)
- Import: 1-2 minutes
- **Total: ~5 minutes**

---

**Ready to deploy?** Follow the steps above and your U-EVENTTRACK will be live on ueventtrack.online! 🚀
