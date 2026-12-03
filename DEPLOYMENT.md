# U-EVENTTRACK v2.0 - Deployment Guide

This guide covers deploying your dynamic U-EventTrack system to production.

---

## 📋 Pre-Deployment Checklist

- [ ] All features tested locally
- [ ] Database backed up
- [ ] `.env` files prepared for production
- [ ] API base URLs updated
- [ ] SSL certificates ready (HTTPS)
- [ ] Domain configured (ueventtrack.online)

---

## 🖥️ Backend Deployment (Laravel)

### Step 1: Prepare Server
```bash
# Requirements:
# - PHP 8.3+
# - MySQL 8.0+
# - Composer
# - Git
```

### Step 2: Clone Repository
```bash
cd /var/www
git clone <your-repo-url> ueventtrack
cd ueventtrack/backend
```

### Step 3: Install Dependencies
```bash
composer install --no-dev --optimize-autoloader
```

### Step 4: Configure Environment
```bash
cp .env.example .env
nano .env
```

**Production `.env` Configuration:**
```env
APP_NAME="U-EventTrack"
APP_ENV=production
APP_KEY=base64:GENERATE_THIS
APP_DEBUG=false
APP_URL=https://ueventtrack.online

# Database
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ueventtrack_prod
DB_USERNAME=ueventtrack_user
DB_PASSWORD=STRONG_RANDOM_PASSWORD

# Session & Queue
SESSION_DRIVER=database
QUEUE_CONNECTION=database

# Cache
CACHE_STORE=database

# CORS
SANCTUM_STATEFUL_DOMAINS=ueventtrack.online,www.ueventtrack.online
SESSION_DOMAIN=.ueventtrack.online
```

### Step 5: Generate Application Key
```bash
php artisan key:generate
```

### Step 6: Run Migrations
```bash
php artisan migrate --force
```

**Verify critical migrations executed:**
```bash
php artisan migrate:status
```

Expected migrations:
- ✅ create_events_table
- ✅ create_attendances_table
- ✅ create_students_table
- ✅ create_fines_table
- ✅ create_presence_checks_table
- ✅ add_event_type_and_check_in_windows_to_events_table
- ✅ add_require_location_to_events_table

### Step 7: Create Admin User
```bash
php artisan tinker
```

```php
// In tinker console:
$admin = new App\Models\User();
$admin->name = 'Administrator';
$admin->email = 'admin@ueventtrack.online';
$admin->password = Hash::make('SecurePassword123!');
$admin->role = 'admin';
$admin->save();

// Exit tinker
exit
```

### Step 8: Optimize for Production
```bash
# Cache routes, config, views
php artisan route:cache
php artisan config:cache
php artisan view:cache

# Optimize composer autoloader
composer dump-autoload --optimize
```

### Step 9: Set Permissions
```bash
# Storage and cache permissions
chown -R www-data:www-data storage bootstrap/cache
chmod -R 775 storage bootstrap/cache
```

### Step 10: Configure Web Server (Nginx Example)
```nginx
# /etc/nginx/sites-available/ueventtrack

server {
    listen 80;
    listen [::]:80;
    server_name ueventtrack.online www.ueventtrack.online;
    
    # Redirect to HTTPS
    return 301 https://$host$request_uri;
}

server {
    listen 443 ssl http2;
    listen [::]:443 ssl http2;
    server_name ueventtrack.online www.ueventtrack.online;

    root /var/www/ueventtrack/backend/public;
    index index.php index.html;

    # SSL Certificates
    ssl_certificate /etc/letsencrypt/live/ueventtrack.online/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/ueventtrack.online/privkey.pem;

    # Security Headers
    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header X-XSS-Protection "1; mode=block" always;

    # Laravel Application
    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }

    # Increase upload size for profile images
    client_max_body_size 10M;
}
```

Enable site:
```bash
ln -s /etc/nginx/sites-available/ueventtrack /etc/nginx/sites-enabled/
nginx -t
systemctl reload nginx
```

### Step 11: Setup SSL with Let's Encrypt
```bash
apt install certbot python3-certbot-nginx
certbot --nginx -d ueventtrack.online -d www.ueventtrack.online
```

### Step 12: Setup Queue Worker (Optional but Recommended)
```bash
# Create supervisor config
nano /etc/supervisor/conf.d/ueventtrack-worker.conf
```

```ini
[program:ueventtrack-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/ueventtrack/backend/artisan queue:work --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=1
redirect_stderr=true
stdout_logfile=/var/www/ueventtrack/backend/storage/logs/worker.log
stopwaitsecs=3600
```

```bash
supervisorctl reread
supervisorctl update
supervisorctl start ueventtrack-worker:*
```

### Step 13: Setup Cron for Scheduled Tasks
```bash
crontab -e -u www-data
```

Add:
```
* * * * * cd /var/www/ueventtrack/backend && php artisan schedule:run >> /dev/null 2>&1
```

---

## 🌐 Frontend Deployment (React Dashboard)

### Step 1: Prepare Build Environment
```bash
cd /var/www/ueventtrack/frontend
npm install
```

### Step 2: Configure API URL
**Create `.env.production`:**
```env
VITE_API_URL=https://ueventtrack.online/api
```

**Update `src/api/axios.js` if needed:**
```javascript
const api = axios.create({
  baseURL: import.meta.env.VITE_API_URL || '/api',
  withCredentials: true,
  // ...
});
```

### Step 3: Build for Production
```bash
npm run build
```

This creates `dist/` folder with optimized static files.

### Step 4: Deploy Static Files
**Option A: Serve from Same Domain (Recommended)**
```bash
# Copy built files to public directory
cp -r dist/* /var/www/ueventtrack/frontend-build/
```

Update Nginx config to serve React app:
```nginx
server {
    listen 443 ssl http2;
    server_name ueventtrack.online;

    root /var/www/ueventtrack/frontend-build;
    index index.html;

    # React Router support
    location / {
        try_files $uri $uri/ /index.html;
    }

    # Proxy API requests to Laravel
    location /api {
        proxy_pass http://localhost:8000;
        proxy_set_header Host $host;
        proxy_set_header X-Real-IP $remote_addr;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto $scheme;
    }

    # Sanctum CSRF cookie route
    location /sanctum/csrf-cookie {
        proxy_pass http://localhost:8000;
        proxy_set_header Host $host;
    }

    # Static assets caching
    location ~* \.(js|css|png|jpg|jpeg|gif|ico|svg|woff|woff2|ttf)$ {
        expires 1y;
        add_header Cache-Control "public, immutable";
    }
}
```

**Option B: Deploy to Vercel/Netlify**
```bash
# Install Vercel CLI
npm i -g vercel

# Deploy
cd frontend
vercel --prod

# Update CORS in backend to allow Vercel domain
```

---

## 📱 Mobile App Deployment (React Native)

### Step 1: Update API Base URL
**Edit `USG_app/src/config/api.jsx`:**
```javascript
export const API_BASE_URL = 'https://ueventtrack.online/api';
// Remove localhost, use production domain
```

### Step 2: Configure App Metadata
**Edit `USG_app/app.json`:**
```json
{
  "expo": {
    "name": "U-EventTrack",
    "slug": "ueventtrack",
    "version": "2.0.0",
    "orientation": "portrait",
    "icon": "./assets/icon.png",
    "splash": {
      "image": "./assets/splash.png",
      "resizeMode": "contain",
      "backgroundColor": "#10b981"
    },
    "updates": {
      "fallbackToCacheTimeout": 0
    },
    "assetBundlePatterns": [
      "**/*"
    ],
    "ios": {
      "supportsTablet": true,
      "bundleIdentifier": "com.minsubongabong.ueventtrack"
    },
    "android": {
      "adaptiveIcon": {
        "foregroundImage": "./assets/adaptive-icon.png",
        "backgroundColor": "#10b981"
      },
      "package": "com.minsubongabong.ueventtrack",
      "permissions": [
        "ACCESS_FINE_LOCATION",
        "ACCESS_COARSE_LOCATION",
        "CAMERA"
      ]
    }
  }
}
```

### Step 3: Build Android APK

**Using Expo EAS Build (Recommended):**
```bash
# Install EAS CLI
npm install -g eas-cli

# Login to Expo account
eas login

# Configure project
eas build:configure

# Build Android APK
eas build --platform android --profile production

# This will give you a download link for the APK
```

**Using Expo Classic Build (Alternative):**
```bash
expo build:android
```

### Step 4: Test APK
1. Download APK from Expo build
2. Install on Android device
3. Test all features:
   - Login
   - GPS check-in
   - Barcode scanning
   - Dashboard data

### Step 5: Publish to Google Play Store (Optional)

**Prerequisites:**
- Google Play Developer account ($25 one-time fee)
- App icons, screenshots, descriptions
- Privacy policy

**Build AAB (App Bundle) for Play Store:**
```bash
eas build --platform android --profile production:aab
```

**Submit to Play Store:**
1. Create app in Google Play Console
2. Upload AAB file
3. Fill app details, screenshots
4. Submit for review

---

## 🔒 Security Hardening

### Backend Security
```bash
# 1. Disable directory listing
# (Already done in Nginx config)

# 2. Hide Laravel version
# Remove X-Powered-By header

# 3. Set proper file permissions
chmod 644 .env
chmod 755 artisan
find storage -type d -exec chmod 755 {} \;
find storage -type f -exec chmod 644 {} \;

# 4. Enable HTTPS only
# Force HTTPS in AppServiceProvider
```

**Add to `AppServiceProvider::boot()`:**
```php
if (config('app.env') === 'production') {
    URL::forceScheme('https');
}
```

### Database Security
```sql
-- Create dedicated database user
CREATE USER 'ueventtrack_user'@'localhost' IDENTIFIED BY 'STRONG_PASSWORD';
GRANT ALL PRIVILEGES ON ueventtrack_prod.* TO 'ueventtrack_user'@'localhost';
FLUSH PRIVILEGES;

-- Remove default test databases
DROP DATABASE IF EXISTS test;
```

### CORS Configuration
**Edit `backend/config/cors.php`:**
```php
return [
    'paths' => ['api/*', 'sanctum/csrf-cookie'],
    'allowed_methods' => ['*'],
    'allowed_origins' => [
        'https://ueventtrack.online',
        'https://www.ueventtrack.online',
    ],
    'allowed_headers' => ['*'],
    'exposed_headers' => [],
    'max_age' => 0,
    'supports_credentials' => true,
];
```

---

## 📊 Monitoring & Maintenance

### Setup Logging
```bash
# Laravel logs
tail -f /var/www/ueventtrack/backend/storage/logs/laravel.log

# Nginx access log
tail -f /var/log/nginx/access.log

# Nginx error log
tail -f /var/log/nginx/error.log
```

### Database Backups
```bash
# Create backup script
nano /usr/local/bin/backup-ueventtrack.sh
```

```bash
#!/bin/bash
DATE=$(date +%Y%m%d_%H%M%S)
BACKUP_DIR="/var/backups/ueventtrack"
mkdir -p $BACKUP_DIR

# Backup database
mysqldump -u ueventtrack_user -p'PASSWORD' ueventtrack_prod > $BACKUP_DIR/db_$DATE.sql

# Backup uploads (if any)
tar -czf $BACKUP_DIR/uploads_$DATE.tar.gz /var/www/ueventtrack/backend/storage/app/public

# Keep only last 7 days
find $BACKUP_DIR -type f -mtime +7 -delete
```

```bash
chmod +x /usr/local/bin/backup-ueventtrack.sh

# Add to crontab
crontab -e
# Add: 0 2 * * * /usr/local/bin/backup-ueventtrack.sh
```

### Performance Monitoring
```bash
# Install Laravel Telescope (dev only)
composer require laravel/telescope --dev
php artisan telescope:install
php artisan migrate

# Or use external monitoring:
# - New Relic
# - Datadog
# - Sentry (error tracking)
```

---

## 🚀 Post-Deployment Tests

### 1. Backend Health Check
```bash
curl https://ueventtrack.online/api/announcements/public
# Should return JSON with announcements
```

### 2. Dashboard Access
- Visit: https://ueventtrack.online
- Login with admin credentials
- Verify all statistics load
- Check charts display

### 3. Mobile App API Connection
- Open mobile app
- Login as student
- Verify dashboard loads
- Try check-in with GPS

### 4. GPS Geofencing Test
- Create test event with GPS coordinates
- Try check-in inside venue (should succeed)
- Try check-in outside venue (should fail with distance error)

### 5. Performance Test
```bash
# Install Apache Bench
apt install apache2-utils

# Test API endpoint
ab -n 100 -c 10 https://ueventtrack.online/api/announcements/public

# Should handle 100 requests with 10 concurrent
```

---

## 🔧 Troubleshooting Production

### Issue: 500 Internal Server Error
**Check:**
```bash
# Laravel logs
tail -n 50 storage/logs/laravel.log

# Nginx error log
tail -n 50 /var/log/nginx/error.log

# PHP-FPM logs
tail -n 50 /var/log/php8.3-fpm.log
```

**Common fixes:**
- Permissions: `chown -R www-data:www-data storage`
- Cache clear: `php artisan cache:clear`
- Config cache: `php artisan config:clear`

### Issue: CORS Errors
**Fix:**
- Verify `SANCTUM_STATEFUL_DOMAINS` in `.env`
- Check `config/cors.php` allowed origins
- Clear config cache: `php artisan config:clear`

### Issue: Session/CSRF Issues
**Fix:**
- Ensure `SESSION_DOMAIN` is correct
- Check cookie settings in browser
- Verify HTTPS is working

### Issue: Database Connection Failed
**Check:**
```bash
# Test database connection
mysql -u ueventtrack_user -p ueventtrack_prod

# Verify .env credentials
cat .env | grep DB_
```

---

## ✅ Deployment Completion Checklist

**Backend:**
- [ ] Laravel backend running on HTTPS
- [ ] Database migrated and seeded
- [ ] Admin user created
- [ ] Logs writable
- [ ] Queue worker running (if used)
- [ ] Cron job configured
- [ ] SSL certificate valid

**Frontend:**
- [ ] React dashboard accessible via HTTPS
- [ ] API requests successful
- [ ] All pages load correctly
- [ ] No console errors
- [ ] Charts display data

**Mobile:**
- [ ] APK built and tested
- [ ] API_BASE_URL points to production
- [ ] GPS permissions requested
- [ ] Check-in works with GPS
- [ ] Error messages clear

**Security:**
- [ ] HTTPS enforced
- [ ] CORS configured correctly
- [ ] File permissions secure
- [ ] `.env` file protected
- [ ] Database user has minimal privileges

**Monitoring:**
- [ ] Log rotation configured
- [ ] Database backups scheduled
- [ ] Error tracking enabled
- [ ] Performance monitoring setup

---

## 🎉 Deployment Complete!

Your U-EventTrack system is now live at:
- **Admin Dashboard:** https://ueventtrack.online
- **API:** https://ueventtrack.online/api
- **Mobile App:** Distributed via APK or Play Store

**Next Steps:**
1. Train admin users
2. Enroll students
3. Create first real event
4. Monitor system performance
5. Gather user feedback

---

**Deployment Date:** January 2026  
**System Version:** v2.0.0  
**Status:** ✅ PRODUCTION READY
