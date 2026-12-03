# Hostinger Deployment Guide - Clear Caches & Deploy Updates

## Step 1: Access Hostinger Terminal

1. Log into your Hostinger account
2. Go to **Hosting** → Select your website
3. Click **Advanced** → **Terminal** (or SSH Access)
4. Open the terminal

## Step 2: Navigate to Your Project

```bash
cd public_html
# or wherever your project is located
# Common paths: ~/domains/ueventtrack.online/public_html
```

## Step 3: Clear Backend Caches

```bash
cd backend

# Clear all Laravel caches
php artisan config:clear
php artisan cache:clear  
php artisan route:clear
php artisan view:clear
php artisan optimize:clear

# IMPORTANT: Run migrations for new database changes
php artisan migrate --force

# Check if migrations ran successfully
php artisan migrate:status

# Rebuild optimized caches (optional but recommended)
php artisan config:cache
php artisan route:cache
```

## Step 4: Rebuild Frontend

```bash
cd ../frontend

# Install any new dependencies
npm install

# Build the production frontend
npm run build

# This creates the dist/ folder with optimized files
```

## Step 5: Clear Browser Cache

After deployment, clear your browser:
- **Chrome/Edge**: Press `Ctrl + Shift + R` or `Ctrl + F5`
- **Firefox**: Press `Ctrl + Shift + R`  
- **Or**: Open DevTools (F12) → Right-click refresh → "Empty Cache and Hard Reload"

## Step 6: Verify Deployment

Check if updates are live:

1. **Check API version:**
   - Go to: `https://ueventtrack.online/api/version-check`
   - Should show: `{"version":"LATEST-2026-12-03-17:00",...}`

2. **Check frontend:**
   - Open the website and hard refresh
   - Check if UI updates are visible

3. **Check barcode:**
   - Open an event and view the barcode
   - It should display without numbers below (displayValue=false)
   - Token should be numeric (11-13 digits)

## Common Issues & Solutions

### Issue 1: "php artisan not found"
**Solution:** Make sure you're in the backend directory
```bash
cd ~/public_html/backend
which php  # Find PHP path
/usr/bin/php artisan cache:clear  # Use full PHP path
```

### Issue 2: "npm not found"  
**Solution:** Node.js might not be installed on shared hosting
- Use Hostinger's Node.js Selector to enable Node.js
- Or build locally and upload the dist/ folder via FTP

### Issue 3: Migrations fail
**Solution:** Check database credentials
```bash
cat .env | grep DB_  # Check database config
php artisan migrate:status  # Check migration status
```

### Issue 4: Permission denied
**Solution:** Fix file permissions
```bash
chmod -R 755 storage bootstrap/cache
chown -R username:username storage bootstrap/cache
```

### Issue 5: Changes still not showing
**Solution:** 
1. Check if Git pulled the latest code:
   ```bash
   git log -1  # Should show latest commit
   # Latest: "3fe62f4 revert: Remove auto-refresh barcode behavior"
   git pull origin main  # Pull latest if needed
   ```

2. Clear OPcache (PHP bytecode cache):
   ```bash
   # Create a file: clear-opcache.php
   <?php
   if (function_exists('opcache_reset')) {
       opcache_reset();
       echo "OPcache cleared!";
   } else {
       echo "OPcache not enabled";
   }
   ?>
   
   # Visit: https://ueventtrack.online/clear-opcache.php
   # Then delete the file for security
   ```

3. Restart PHP (if you have permission):
   ```bash
   # Varies by hosting, common commands:
   systemctl restart php-fpm
   # or
   service php8.1-fpm restart
   # or use Hostinger's control panel to restart
   ```

## Alternative: Deploy without SSH

If you don't have SSH access:

### Method A: Use Hostinger's Git Deploy
1. Go to Hostinger Panel → **Git Version Control**
2. Click **Pull Changes** or **Deploy**
3. Wait for deployment to complete

### Method B: Manual File Upload
1. Build frontend locally:
   ```bash
   cd frontend
   npm run build
   ```
2. Upload `frontend/dist/*` to production via FTP
3. Upload changed backend files via FTP

### Method C: Use Hostinger's PHP Artisan Tool
Some Hostinger plans have a built-in PHP Artisan runner:
1. Go to **Advanced** → **PHP Artisan**
2. Run commands one by one:
   - `config:clear`
   - `cache:clear`
   - `migrate --force`

## Verification Checklist

After deployment, verify:

- [ ] Git commit matches production: `git log -1`
- [ ] Migrations ran: Check `dynamic_barcode_token` column exists
- [ ] Caches cleared: Changes visible immediately
- [ ] Browser cache cleared: Hard refresh works
- [ ] API endpoint works: Test `/api/version-check`
- [ ] Frontend updates visible: Check UI changes
- [ ] Barcode works: Test scanning with mobile app
- [ ] No errors: Check logs at `storage/logs/laravel.log`

## Quick Cache Clear Script

Create a file `deploy.sh` in your project root:

```bash
#!/bin/bash
echo "🚀 Deploying updates..."

cd backend
php artisan config:clear
php artisan cache:clear
php artisan route:clear
php artisan view:clear
php artisan migrate --force
php artisan optimize

cd ../frontend
npm install
npm run build

echo "✅ Deployment complete! Clear your browser cache."
```

Make it executable and run:
```bash
chmod +x deploy.sh
./deploy.sh
```

## Need Help?

If issues persist:
1. Check Hostinger error logs (usually in `~/logs/`)
2. Check Laravel logs: `backend/storage/logs/laravel.log`
3. Enable debug mode temporarily: Set `APP_DEBUG=true` in `.env`
4. Contact Hostinger support for server-specific issues

---

**Remember:** Always test on staging/local before deploying to production!
