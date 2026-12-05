# Production Deployment Guide - Fines System

## ⚠️ CRITICAL: The Issue

After `git pull` and `git push`, fines aren't showing in production because:

1. **Code is deployed** ✅ but...
2. **Database fines records may not exist** ❌
3. **Production might need migration/seeding** ❌
4. **Caches aren't cleared** ❌

## 🎯 Complete Production Deployment Process

### Step 1: SSH into Production Server

```bash
ssh your-user@ueventtrack.online
# OR
ssh your-user@your-server-ip
```

### Step 2: Navigate to Project Directory

```bash
cd /var/www/ueventtrack
# OR wherever your project is located
cd /home/username/ueventtrack
```

### Step 3: Pull Latest Code

```bash
git pull origin main
```

### Step 4: Backend Deployment - **CRITICAL STEPS**

```bash
cd backend

# 1. Install/Update dependencies
composer install --no-dev --optimize-autoloader

# 2. Run migrations (creates new tables/columns)
php artisan migrate --force

# 3. Clear ALL caches
php artisan config:clear
php artisan cache:clear
php artisan route:clear
php artisan view:clear
php artisan optimize:clear

# 4. Rebuild optimized cache
php artisan config:cache
php artisan route:cache
php artisan view:cache

# 5. Set proper permissions
chmod -R 775 storage bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache
```

### Step 5: **GENERATE MISSING FINES** ⭐

This is the critical step that's probably missing:

```bash
# Check current fines status
php artisan fines:diagnose

# If you see "0 fines" or "Late attendances WITHOUT fines", run:
php artisan fines:sync-late

# This will create fines for all existing late attendances
```

### Step 6: Frontend Deployment (if using SPA)

```bash
cd ../frontend

# Install/Update dependencies
npm install

# Build for production
npm run build

# If using Vite, the build goes to 'dist' folder
# Copy to public directory (if needed)
# cp -r dist/* ../backend/public/
```

### Step 7: Restart Services

**If using PHP-FPM + Nginx:**
```bash
sudo systemctl restart php8.2-fpm
sudo systemctl restart nginx
```

**If using Apache:**
```bash
sudo systemctl restart apache2
```

**If using PM2 for Node.js:**
```bash
pm2 restart all
```

**If using Laravel Octane:**
```bash
php artisan octane:reload
```

### Step 8: Verify Deployment

```bash
# 1. Check fines exist in database
cd backend
php artisan tinker --execute="echo 'Total Fines: ' . App\\Models\\Fine::count() . PHP_EOL; echo 'Late Fines: ' . App\\Models\\Fine::where('violation_type', 'late')->count();"

# 2. Test API endpoint
curl -X GET https://ueventtrack.online/api/fines \
  -H "Authorization: Bearer YOUR_ADMIN_TOKEN" \
  -H "Accept: application/json"

# 3. Test statistics endpoint
curl -X GET https://ueventtrack.online/api/fines/statistics \
  -H "Authorization: Bearer YOUR_ADMIN_TOKEN" \
  -H "Accept: application/json"
```

---

## 🔥 Quick Deploy Script (Save as `deploy.sh`)

Create this file on your production server:

```bash
#!/bin/bash
# deploy.sh - Quick deployment script for ueventtrack

echo "🚀 Starting deployment..."

# Navigate to project
cd /var/www/ueventtrack || exit

# Pull latest code
echo "📥 Pulling latest code..."
git pull origin main

# Backend deployment
echo "🔧 Deploying backend..."
cd backend
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan config:clear
php artisan cache:clear
php artisan route:clear
php artisan view:clear
php artisan config:cache
php artisan route:cache

# Generate missing fines
echo "💰 Syncing fines..."
php artisan fines:sync-late

# Frontend deployment
echo "🎨 Building frontend..."
cd ../frontend
npm install --production
npm run build

# Restart services
echo "🔄 Restarting services..."
sudo systemctl restart php8.2-fpm
sudo systemctl restart nginx

# Verify
echo "✅ Checking deployment..."
cd ../backend
php artisan fines:diagnose

echo "✅ Deployment complete!"
echo "🌐 Check: https://ueventtrack.online/fines"
```

**Usage:**
```bash
chmod +x deploy.sh
./deploy.sh
```

---

## 🐛 Troubleshooting Production Issues

### Issue 1: Fines Page Shows "No Data"

**Diagnosis:**
```bash
cd backend

# Check if fines exist in database
php artisan tinker --execute="App\\Models\\Fine::count();"

# Check if late attendances exist
php artisan tinker --execute="App\\Models\\Attendance::where('status', 'late')->count();"
```

**Solution:**
```bash
# Generate fines for all late attendances
php artisan fines:sync-late

# Verify
php artisan fines:diagnose
```

### Issue 2: API Returns 500 Error

**Check Laravel logs:**
```bash
tail -f backend/storage/logs/laravel.log
```

**Common causes:**
- Missing migrations: `php artisan migrate --force`
- Cache issues: `php artisan optimize:clear`
- Permission issues: `chmod -R 775 storage`
- Database connection: Check `.env` file

### Issue 3: Frontend Shows Old Data

**Solution:**
```bash
# Clear browser cache (Ctrl+Shift+Delete)
# OR force reload (Ctrl+F5)

# Clear server cache
cd backend
php artisan cache:clear
php artisan view:clear

# Rebuild frontend
cd ../frontend
rm -rf dist node_modules/.vite
npm install
npm run build
```

### Issue 4: "Class Not Found" Errors

**Solution:**
```bash
cd backend
composer dump-autoload
php artisan optimize:clear
php artisan config:cache
```

### Issue 5: Database Shows Fines But Frontend Doesn't

**Check API Response:**
```bash
# Get a valid token from browser (F12 → Application → Local Storage)
curl -X GET https://ueventtrack.online/api/fines \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Accept: application/json" \
  -v

# Should return: {"data": [ {...} ]}
```

**Check CORS:**
```bash
# Edit backend/config/cors.php
# Make sure your frontend domain is allowed
```

---

## 📊 Production Health Check Commands

```bash
cd /var/www/ueventtrack/backend

# 1. Database connectivity
php artisan tinker --execute="DB::connection()->getPdo();"

# 2. Check tables exist
php artisan tinker --execute="Schema::hasTable('fines');"

# 3. Count records
php artisan tinker --execute="echo 'Students: ' . App\\Models\\Student::count() . PHP_EOL; echo 'Events: ' . App\\Models\\Event::count() . PHP_EOL; echo 'Attendances: ' . App\\Models\\Attendance::count() . PHP_EOL; echo 'Fines: ' . App\\Models\\Fine::count();"

# 4. Check late attendances without fines
php artisan fines:diagnose

# 5. Check web server is running
sudo systemctl status nginx
sudo systemctl status php8.2-fpm
```

---

## 🎯 Complete Deployment Checklist

### Before Deployment:
- [ ] All changes committed locally
- [ ] Code pushed to GitHub/GitLab: `git push origin main`
- [ ] Tests pass locally: `php artisan test`

### During Deployment:
- [ ] SSH into production server
- [ ] Pull latest code: `git pull origin main`
- [ ] Install dependencies: `composer install`
- [ ] Run migrations: `php artisan migrate --force`
- [ ] Clear caches: `php artisan optimize:clear`
- [ ] **Generate missing fines: `php artisan fines:sync-late`** ⭐
- [ ] Build frontend: `npm run build`
- [ ] Restart services: `systemctl restart nginx php8.2-fpm`

### After Deployment:
- [ ] Check logs: `tail -f storage/logs/laravel.log`
- [ ] Run diagnostics: `php artisan fines:diagnose`
- [ ] Test API: `curl https://ueventtrack.online/api/fines`
- [ ] Test frontend: Visit https://ueventtrack.online/fines
- [ ] Clear browser cache and test again

---

## 🔐 Production Environment Variables

Make sure production `.env` has:

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://ueventtrack.online

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=your_production_db
DB_USERNAME=your_db_user
DB_PASSWORD=your_db_password

FRONTEND_URL=https://ueventtrack.online
SESSION_DOMAIN=.ueventtrack.online
SANCTUM_STATEFUL_DOMAINS=ueventtrack.online

CACHE_DRIVER=redis  # or file
QUEUE_CONNECTION=redis  # or database
SESSION_DRIVER=redis  # or database
```

---

## 🚨 Emergency Rollback

If deployment breaks production:

```bash
cd /var/www/ueventtrack

# Rollback to previous commit
git log --oneline -5  # Find previous working commit
git checkout COMMIT_HASH

# Redeploy
cd backend
composer install
php artisan migrate
php artisan optimize:clear

sudo systemctl restart nginx php8.2-fpm
```

---

## 📞 Support

If fines still don't show after following this guide:

1. **Share diagnostics output:**
   ```bash
   php artisan fines:diagnose > fines-report.txt
   cat fines-report.txt
   ```

2. **Share API response:**
   ```bash
   curl https://ueventtrack.online/api/fines -H "Authorization: Bearer TOKEN"
   ```

3. **Share Laravel logs:**
   ```bash
   tail -100 storage/logs/laravel.log
   ```

---

## ✅ Success Indicators

After successful deployment, you should see:

1. ✅ Fines page loads without errors
2. ✅ Statistics cards show correct amounts
3. ✅ Table displays fines data
4. ✅ Filters work (All/Unpaid/Paid/Waived)
5. ✅ New late check-ins create fines automatically
6. ✅ `php artisan fines:diagnose` shows healthy stats
