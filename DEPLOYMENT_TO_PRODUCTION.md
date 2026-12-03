# Deploy U-EVENTTRACK to ueventtrack.online

## Current Database Information
- **Database Name:** UE
- **Local Host:** 127.0.0.1:3306
- **Data Includes:**
  - 1 Admin user (admin@minsu.edu.ph / admin123)
  - 100 Students across 9 programs
  - 5 Events with attendance records
  - 156 Fines totaling ₱5,925.00

---

## Method 1: Export via phpMyAdmin (Recommended)

### Step 1: Export Local Database

1. **Open phpMyAdmin**
   - URL: http://localhost/phpmyadmin
   - Or access via XAMPP/Laragon control panel

2. **Select Database**
   - Click on "UE" database in left sidebar

3. **Export Data**
   - Click "Export" tab at the top
   - Select "Quick" export method
   - Format: SQL
   - Click "Go"
   - Save file as: `ueventtrack_backup_2026-12-03.sql`

### Step 2: Upload to Production

1. **Login to ueventtrack.online phpMyAdmin**
   - URL: https://ueventtrack.online/phpmyadmin
   - Or via cPanel > phpMyAdmin

2. **Prepare Production Database**
   ```sql
   -- Create database if not exists
   CREATE DATABASE IF NOT EXISTS ueventtrack_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   
   -- Use the database
   USE ueventtrack_db;
   
   -- Optional: Drop all tables if re-importing
   -- SET FOREIGN_KEY_CHECKS = 0;
   -- [List of DROP TABLE statements]
   -- SET FOREIGN_KEY_CHECKS = 1;
   ```

3. **Import SQL File**
   - Select your production database
   - Click "Import" tab
   - Choose file: `ueventtrack_backup_2026-12-03.sql`
   - Format: SQL
   - Click "Go"
   - Wait for import to complete

4. **Verify Import**
   - Check tables are created
   - Verify record counts match:
     - users: 1
     - students: 100
     - events: 5
     - attendances: ~300
     - fines: 156

---

## Method 2: Export via MySQL Command (If Available)

### Step 1: Export Database

```bash
# Navigate to project directory
cd d:/Ueventtrack/Ueventtrack_2

# Export full database
mysqldump -u root -p UE > ueventtrack_backup.sql

# Or export with compression
mysqldump -u root -p UE | gzip > ueventtrack_backup.sql.gz
```

### Step 2: Upload via SSH

```bash
# Upload file to server
scp ueventtrack_backup.sql user@ueventtrack.online:/home/user/

# SSH into server
ssh user@ueventtrack.online

# Import database
mysql -u username -p database_name < ueventtrack_backup.sql
```

---

## Method 3: Use Laravel Seeders (Fresh Install)

This method recreates the data on production instead of importing.

### Step 1: Deploy Code to Production

```bash
# On production server
cd /path/to/ueventtrack

# Pull latest code
git pull origin main

# Install dependencies
composer install --no-dev --optimize-autoloader
npm install
npm run build
```

### Step 2: Configure Production Environment

Edit `.env` file on production:

```env
APP_NAME="U-EVENTTRACK"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://ueventtrack.online

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=ueventtrack_db
DB_USERNAME=your_db_username
DB_PASSWORD=your_db_password

MAIL_MAILER=smtp
MAIL_HOST=your_mail_host
MAIL_PORT=587
MAIL_USERNAME=your_email
MAIL_PASSWORD=your_password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=noreply@ueventtrack.online
MAIL_FROM_NAME="${APP_NAME}"
```

### Step 3: Run Migrations and Seeders

```bash
# Run migrations
php artisan migrate --force

# Seed database (creates same data as local)
php artisan db:seed --force

# Cache configuration
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Set permissions
chmod -R 755 storage bootstrap/cache
```

---

## Method 4: Manual SQL Export (Alternative)

If phpMyAdmin has file size limits, export tables individually:

### Export Commands

```sql
-- Export users
SELECT * INTO OUTFILE '/tmp/users.csv'
FIELDS TERMINATED BY ','
ENCLOSED BY '"'
LINES TERMINATED BY '\n'
FROM users;

-- Export students
SELECT * INTO OUTFILE '/tmp/students.csv'
FIELDS TERMINATED BY ','
ENCLOSED BY '"'
LINES TERMINATED BY '\n'
FROM students;

-- Repeat for other tables...
```

### Import on Production

```sql
-- Import users
LOAD DATA INFILE '/tmp/users.csv'
INTO TABLE users
FIELDS TERMINATED BY ','
ENCLOSED BY '"'
LINES TERMINATED BY '\n';

-- Repeat for other tables...
```

---

## Post-Deployment Checklist

### 1. Verify Database Connection
```bash
php artisan tinker
>>> DB::connection()->getPdo();
>>> App\Models\User::count(); // Should return 1
>>> App\Models\Student::count(); // Should return 100
>>> App\Models\Event::count(); // Should return 5
```

### 2. Update Admin Credentials (Optional)
```bash
php artisan tinker
>>> $admin = App\Models\User::where('email', 'admin@minsu.edu.ph')->first();
>>> $admin->password = Hash::make('new_secure_password');
>>> $admin->save();
```

### 3. Test Login
- Visit https://ueventtrack.online/login
- Login with: admin@minsu.edu.ph / admin123
- Verify dashboard shows correct stats

### 4. Test API Endpoints
```bash
# Test public events endpoint
curl https://ueventtrack.online/api/events/public

# Test authenticated endpoint (with token)
curl -H "Authorization: Bearer YOUR_TOKEN" \
     https://ueventtrack.online/api/events
```

### 5. Check File Permissions
```bash
# Storage directory
ls -la storage/

# Bootstrap cache
ls -la bootstrap/cache/

# Should be writable by web server
# If not: sudo chown -R www-data:www-data storage bootstrap/cache
```

### 6. Configure SSL/HTTPS
- Ensure SSL certificate is installed
- Force HTTPS in `.env`: `APP_URL=https://ueventtrack.online`
- Add to `app/Http/Middleware/TrustProxies.php` if behind proxy

### 7. Setup Scheduled Tasks (Optional)
```bash
# Add to crontab
crontab -e

# Add this line:
* * * * * cd /path/to/ueventtrack && php artisan schedule:run >> /dev/null 2>&1
```

### 8. Configure Queue Worker (Optional)
```bash
# Install Supervisor
sudo apt install supervisor

# Create config: /etc/supervisor/conf.d/ueventtrack-worker.conf
[program:ueventtrack-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /path/to/ueventtrack/artisan queue:work --sleep=3 --tries=3
autostart=true
autorestart=true
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile=/path/to/ueventtrack/storage/logs/worker.log
```

---

## Backup Strategy (Post-Deployment)

### Automated Daily Backups

1. **Install Laravel Backup Package**
```bash
composer require spatie/laravel-backup
php artisan vendor:publish --provider="Spatie\Backup\BackupServiceProvider"
```

2. **Configure Backup**
Edit `config/backup.php`:
```php
'destination' => [
    'disks' => ['local', 's3'], // Add backup destinations
],
```

3. **Schedule Backups**
In `app/Console/Kernel.php`:
```php
protected function schedule(Schedule $schedule)
{
    $schedule->command('backup:clean')->daily()->at('01:00');
    $schedule->command('backup:run')->daily()->at('02:00');
}
```

---

## Troubleshooting

### Issue: Import Timeout
**Solution:** Increase PHP limits in `php.ini`:
```ini
max_execution_time = 300
max_input_time = 300
memory_limit = 512M
post_max_size = 128M
upload_max_filesize = 128M
```

### Issue: Foreign Key Constraints
**Solution:** Disable during import:
```sql
SET FOREIGN_KEY_CHECKS = 0;
-- Import statements here
SET FOREIGN_KEY_CHECKS = 1;
```

### Issue: Character Encoding Errors
**Solution:** Ensure UTF-8 encoding:
```sql
SET NAMES utf8mb4;
SET CHARACTER SET utf8mb4;
-- Import statements here
```

### Issue: Permission Denied
**Solution:**
```bash
sudo chown -R www-data:www-data /path/to/ueventtrack
sudo chmod -R 755 /path/to/ueventtrack
sudo chmod -R 775 storage bootstrap/cache
```

---

## Quick Export Commands for Your System

Since mysqldump isn't available in your PATH, here are alternatives:

### Option A: Using XAMPP/Laragon MySQL
```powershell
# Find your MySQL installation
Get-ChildItem -Path C:\ -Filter mysqldump.exe -Recurse -ErrorAction SilentlyContinue

# Example paths:
C:\xampp\mysql\bin\mysqldump.exe -u root UE > backup.sql
C:\laragon\bin\mysql\mysql-8.0.30-winx64\bin\mysqldump.exe -u root UE > backup.sql
```

### Option B: Using PowerShell Script
```powershell
# Save as export_db.ps1
$mysqlPath = "C:\xampp\mysql\bin\mysqldump.exe"  # Adjust path
$timestamp = Get-Date -Format "yyyy-MM-dd_HHmmss"
$outputFile = "ueventtrack_backup_$timestamp.sql"

& $mysqlPath -u root UE > $outputFile

if (Test-Path $outputFile) {
    $size = (Get-Item $outputFile).Length / 1KB
    Write-Host "✅ Exported: $outputFile ($([math]::Round($size, 2)) KB)"
} else {
    Write-Host "❌ Export failed"
}
```

### Option C: Using Laravel Package
```bash
# Install backup package
composer require spatie/laravel-backup

# Run backup
php artisan backup:run --only-db

# Backup stored in: storage/app/[APP_NAME]/
```

---

## Production Environment Variables

Make sure these are set correctly on ueventtrack.online:

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://ueventtrack.online

# Database
DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=ueventtrack_db
DB_USERNAME=ueventtrack_user
DB_PASSWORD=your_secure_password

# Cache
CACHE_DRIVER=redis  # Or 'file' if Redis not available
SESSION_DRIVER=redis  # Or 'database'
QUEUE_CONNECTION=redis  # Or 'database'

# Redis (if available)
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379
```

---

## Final Steps After Upload

1. **Clear all caches:**
```bash
php artisan cache:clear
php artisan config:clear
php artisan route:clear
php artisan view:clear
```

2. **Re-cache for production:**
```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

3. **Test the application:**
- Login as admin
- View events
- Check student list
- Verify attendance records
- Test fine management

4. **Monitor logs:**
```bash
tail -f storage/logs/laravel.log
```

---

## Security Recommendations

1. **Change default passwords** on production
2. **Enable HTTPS** (force redirect in `.htaccess`)
3. **Hide sensitive files:**
   - Add `.env` to `.gitignore` (already done)
   - Restrict access to `/vendor`, `/storage`
4. **Setup firewall rules**
5. **Enable rate limiting** on API endpoints
6. **Regular backups** (automated)
7. **Keep dependencies updated:** `composer update --no-dev`

---

## Support

If you encounter issues:
1. Check `storage/logs/laravel.log`
2. Enable debug mode temporarily: `APP_DEBUG=true`
3. Check server error logs: `/var/log/apache2/error.log` or `/var/log/nginx/error.log`

---

**Last Updated:** December 3, 2026  
**Version:** 2.0.2  
**Status:** Ready for Production Deployment 🚀
