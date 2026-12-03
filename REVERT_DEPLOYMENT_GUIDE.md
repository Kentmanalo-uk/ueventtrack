# Revert Deployment Guide for ueventtrack.online

## ✅ What Was Done Locally

The commit `8691aa5` (labeled "data") has been reverted with a new commit `40e231f`.

**Reverted changes include:**
- Removed program field from events
- Removed new migrations (require_location, program)
- Removed updated seeders (StudentSeeder, EventSeeder, AttendanceSeeder, FineSeeder)
- Removed test files (test_api_response.php, test_event_data.php)

---

## 🚀 Deploy the Revert to Production

### Method 1: Via SSH (Recommended - Fastest)

1. **SSH into your server:**
   ```bash
   ssh user@ueventtrack.online
   ```

2. **Navigate to project directory:**
   ```bash
   cd /path/to/ueventtrack
   # Common paths:
   # /home/username/public_html
   # /var/www/html/ueventtrack
   # /home/username/ueventtrack.online
   ```

3. **Pull the reverted code:**
   ```bash
   git pull origin main
   ```

4. **Clear Laravel caches:**
   ```bash
   php artisan config:clear
   php artisan cache:clear
   php artisan route:clear
   php artisan view:clear
   ```

5. **Verify revert:**
   ```bash
   git log --oneline -3
   # Should show:
   # 40e231f Revert "data"
   # 8691aa5 data
   # f8378c5 docs: add comprehensive...
   ```

---

### Method 2: Via cPanel Git Version Control

1. **Login to cPanel**
   - URL: https://ueventtrack.online/cpanel

2. **Open Git Version Control**
   - Find "Git Version Control" in search or under "Files"

3. **Manage Repository**
   - Click "Manage" on your repository

4. **Pull/Deploy**
   - Click "Update from Remote" or "Pull"
   - Should pull commit `40e231f`

5. **Clear Cache via Terminal**
   - In cPanel, open "Terminal"
   - Navigate to project: `cd public_html` (or your path)
   - Run:
     ```bash
     php artisan config:clear
     php artisan cache:clear
     ```

---

### Method 3: Via FTP (Manual - Slower)

1. **Download reverted files from local:**
   - `backend/app/Http/Controllers/AttendanceController.php`
   - `backend/app/Http/Controllers/AuthController.php`
   - `backend/app/Models/Event.php`
   - `backend/database/seeders/DatabaseSeeder.php`
   - `backend/database/seeders/UserSeeder.php`

2. **Upload via FTP:**
   - Connect to ueventtrack.online via FTP
   - Upload files to their respective locations

3. **Delete files that were added in commit 8691aa5:**
   - `backend/database/migrations/2026_12_02_161001_add_require_location_to_events_table.php`
   - `backend/database/migrations/2026_12_03_020235_add_program_to_events_table.php`
   - `backend/database/seeders/AttendanceSeeder.php`
   - `backend/database/seeders/EventSeeder.php`
   - `backend/database/seeders/FineSeeder.php`
   - `backend/database/seeders/StudentSeeder.php`
   - `backend/test_api_response.php`
   - `backend/test_event_data.php`

4. **Clear cache:**
   - Use cPanel Terminal or create a PHP script to clear cache

---

## 🗄️ Database Considerations

### If Migrations Were Run on Production

If you ran these migrations on production:
- `add_require_location_to_events_table`
- `add_program_to_events_table`

You need to rollback the migrations:

```bash
# SSH into server
ssh user@ueventtrack.online
cd /path/to/ueventtrack

# Rollback last 2 migrations
php artisan migrate:rollback --step=2

# Verify migrations rolled back
php artisan migrate:status
```

**OR via MySQL directly:**

```sql
-- Connect to database
mysql -u username -p database_name

-- Remove program column
ALTER TABLE events DROP COLUMN program;

-- Remove require_location column (if exists)
ALTER TABLE events DROP COLUMN require_location;

-- Remove migration records
DELETE FROM migrations WHERE migration IN (
    '2026_12_02_161001_add_require_location_to_events_table',
    '2026_12_03_020235_add_program_to_events_table'
);
```

### If Seeders Were Run on Production

If you ran `php artisan db:seed` on production, you now have:
- 100 test students
- 5 events with test data
- Test attendance records
- Test fines

**Options:**

1. **Keep test data** (if useful for testing)
2. **Clear test data** (restore original production data)
   ```sql
   -- Backup first!
   TRUNCATE TABLE attendances;
   TRUNCATE TABLE fines;
   DELETE FROM events WHERE id > [your_last_production_event_id];
   DELETE FROM students WHERE id > [your_last_production_student_id];
   DELETE FROM users WHERE email = 'admin@minsu.edu.ph';
   ```

3. **Restore from backup** (if you have one)
   ```bash
   mysql -u username -p database_name < backup_before_seeding.sql
   ```

---

## ✅ Verification Checklist

After deploying the revert:

- [ ] Website loads without errors
- [ ] Dashboard displays correctly (not "Failed to load dashboard")
- [ ] Git log shows revert commit: `40e231f Revert "data"`
- [ ] Events page works
- [ ] Students page works
- [ ] No program column in events (if that wasn't in production before)
- [ ] Production data is intact (not overwritten by test data)

---

## 🔍 Check Current Production State

Before applying revert, check what's on production:

```bash
# SSH into server
ssh user@ueventtrack.online
cd /path/to/ueventtrack

# Check current commit
git log --oneline -1

# Check if migrations were run
php artisan migrate:status | grep "add_program_to_events"

# Check database
mysql -u username -p database_name -e "DESCRIBE events;" | grep "program"
```

---

## 🆘 Troubleshooting

### "Failed to load dashboard" after revert

**Cause:** Cache not cleared

**Fix:**
```bash
php artisan config:clear
php artisan cache:clear
php artisan route:clear
php artisan view:clear
```

### Database errors after revert

**Cause:** Migrations were run but not rolled back

**Fix:**
```bash
# Rollback migrations
php artisan migrate:rollback --step=2

# Or manually drop columns via SQL
```

### Git pull fails

**Error:** "Your local changes would be overwritten"

**Fix:**
```bash
# Stash local changes
git stash

# Pull changes
git pull origin main

# Apply stash if needed
git stash pop
```

---

## 📋 Summary of What's Reverted

### Code Changes Reverted:
- ❌ Program field functionality removed
- ❌ Updated seeders removed
- ❌ New migrations removed
- ❌ Test files removed
- ✅ Back to commit `f8378c5` functionality

### Database (if migrations were run):
- Need to manually rollback migrations
- May need to restore data if seeders were run

---

## 🔐 Security Note

The commit accidentally pushed contained:
- Test database credentials
- Sample user accounts (admin@minsu.edu.ph / admin123)
- 100 test students

**If production was seeded:**
1. Change admin password immediately
2. Remove test accounts
3. Verify no unauthorized access occurred

---

## 📞 Need Help?

**Check logs:**
```bash
# Laravel logs
tail -f storage/logs/laravel.log

# Web server logs
tail -f /var/log/apache2/error.log  # Apache
tail -f /var/log/nginx/error.log    # Nginx
```

**Common issues:**
1. Cache not cleared → Run cache:clear commands
2. Permissions wrong → `chmod -R 775 storage bootstrap/cache`
3. Database out of sync → Rollback migrations or restore backup

---

**Status:** ✅ Revert commit created and pushed  
**Next Step:** Deploy revert to production server  
**Time:** ~5-10 minutes  

**Current State:**
- Local: ✅ Reverted to pre-"data" commit
- Remote (GitHub): ✅ Revert pushed
- Production (ueventtrack.online): ⏳ Needs deployment

---

**Last Updated:** December 3, 2026  
**Revert Commit:** 40e231f  
**Original Commit:** 8691aa5 (reverted)
