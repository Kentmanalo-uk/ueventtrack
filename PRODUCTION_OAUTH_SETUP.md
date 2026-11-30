# Production OAuth Setup for ueventtrack.online

## Critical Steps for Production Deployment

### Step 1: Publish OAuth Consent Screen

Your OAuth app is currently in **Testing** mode, which limits sign-ins to specific test users only. For production:

1. **Go to Google Cloud Console**: https://console.cloud.google.com/apis/credentials/consent?project=uevent-512603
2. **Click "PUBLISH APP"** button
3. **Submit for verification** (required for production use)
   - Fill out the OAuth app verification form
   - Provide app details, privacy policy, terms of service
   - Google will review (takes 1-7 days typically)

**Alternative for Quick Launch:**
- Keep in "Testing" mode
- Add all users who need access as "Test users"
- Limit: 100 test users maximum
- Good for internal use, not suitable for public access

### Step 2: Update Google OAuth Client Redirect URIs

**Web OAuth Client** (`1030695005918-aaav99eu0h5mtmo6vpna0gbrtlf42m95`)

**Authorized redirect URIs:**
```
https://ueventtrack.online/api/auth/google/callback
https://ueventtrack.online/auth/google/callback
http://localhost:8000/api/auth/google/callback (for development)
http://localhost:3000/auth/google/callback (for development)
```

**Authorized JavaScript origins:**
```
https://ueventtrack.online
http://localhost:3000 (for development)
```

### Step 3: Backend Production Configuration

**On your production server**, create/update `.env` file:

```env
APP_NAME=UEventTrack
APP_ENV=production
APP_DEBUG=false
APP_URL=https://ueventtrack.online

# Database (use your production database credentials)
DB_CONNECTION=mysql
DB_HOST=your-production-db-host
DB_PORT=3306
DB_DATABASE=your-production-db-name
DB_USERNAME=your-production-db-user
DB_PASSWORD=your-production-db-password

# Session
SESSION_DRIVER=database
SESSION_DOMAIN=.ueventtrack.online

# Google OAuth
GOOGLE_CLIENT_ID=1030695005918-aaav99eu0h5mtmo6vpna0gbrtlf42m95.apps.googleusercontent.com
GOOGLE_CLIENT_SECRET=your-google-client-secret-here
GOOGLE_REDIRECT_URI=https://ueventtrack.online/api/auth/google/callback

# Sanctum (for API authentication)
SANCTUM_STATEFUL_DOMAINS=ueventtrack.online,www.ueventtrack.online
SESSION_DOMAIN=.ueventtrack.online
```

**Important**: Get your `GOOGLE_CLIENT_SECRET` from Google Cloud Console:
1. Go to: https://console.cloud.google.com/apis/credentials?project=uevent-512603
2. Click on your Web OAuth client
3. Copy the "Client secret"
4. Add it to your production `.env` file

### Step 4: Frontend Production Build

**Build frontend with production environment:**

```bash
cd frontend
npm run build
```

The build process will use `.env.production` automatically.

**Deploy the `dist` folder** to your web server.

### Step 5: Backend Production Deployment

**On your production server:**

```bash
# Navigate to backend directory
cd /path/to/backend

# Install dependencies
composer install --no-dev --optimize-autoloader

# Cache configuration
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Run migrations
php artisan migrate --force

# Link storage
php artisan storage:link

# Set permissions
chmod -R 775 storage bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache
```

### Step 6: Mobile App Configuration (USG_app)

**For mobile app**, you don't need to change anything if using the same OAuth client. The mobile app uses:
- Web Client ID for iOS/Expo Go
- Android Client ID for Android builds

**Current configuration is correct:**
```javascript
clientId: '1030695005918-aaav99eu0h5mtmo6vpna0gbrtlf42m95.apps.googleusercontent.com'
```

The mobile app calls:
```
POST https://ueventtrack.online/api/auth/google/mobile
```

Make sure this route is accessible in production.

### Step 7: SSL/HTTPS Configuration

**Critical**: Google OAuth requires HTTPS in production.

Make sure your server has:
- Valid SSL certificate (Let's Encrypt is free)
- All traffic redirected from HTTP to HTTPS
- Mixed content warnings resolved

### Step 8: CORS Configuration

**Update `config/cors.php` on backend:**

```php
'paths' => ['api/*', 'sanctum/csrf-cookie', 'auth/*'],

'allowed_origins' => [
    'https://ueventtrack.online',
    'http://localhost:3000', // for development
],

'allowed_origins_patterns' => [],

'supports_credentials' => true,
```

### Step 9: Testing Production OAuth

**Test flow:**
1. Go to https://ueventtrack.online
2. Click "Sign in with Google"
3. Should see Google sign-in popup
4. After signing in, should redirect back to your app
5. User should be signed in successfully

**If errors occur:**
- Check browser console
- Check backend logs: `storage/logs/laravel.log`
- Verify redirect URIs match exactly
- Verify HTTPS is working
- Check CORS settings

## Quick Reference

### Environment URLs

| Environment | Frontend URL | Backend URL |
|------------|--------------|-------------|
| Development | http://localhost:3000 | http://localhost:8000 |
| Production | https://ueventtrack.online | https://ueventtrack.online/api |

### OAuth Endpoints

| Endpoint | Method | Purpose |
|----------|--------|---------|
| `/api/auth/google` | GET | Get Google OAuth URL |
| `/api/auth/google/callback` | GET | Handle OAuth redirect |
| `/api/auth/google/callback` | POST | Handle web sign-in |
| `/api/auth/google/mobile` | POST | Handle mobile sign-in |

### User Roles & Access

| Role | Web Access | Mobile Access |
|------|------------|---------------|
| Admin | ✅ Allowed | ❌ Use web instead |
| Officer | ✅ Allowed | ❌ Use web instead |
| Student | ❌ Blocked | ✅ Allowed |

## Troubleshooting

### "redirect_uri_mismatch" error
- The redirect URI in your request doesn't match what's configured in Google Cloud Console
- Check exact URL including http/https, trailing slashes

### "Access blocked: This app's request is invalid"
- OAuth consent screen not published OR
- User not added as test user (if in Testing mode)

### "invalid_client" error
- Client ID or Client Secret is incorrect
- Check `.env` file has correct credentials

### Users can't sign in on production
- Verify OAuth app is published OR users are added as test users
- Check redirect URIs are correct for production domain
- Verify HTTPS is working

## Security Checklist

- [ ] `APP_DEBUG=false` in production
- [ ] Strong `APP_KEY` generated
- [ ] Database credentials secured
- [ ] Google Client Secret is kept private (never commit to git)
- [ ] HTTPS enabled with valid SSL certificate
- [ ] CORS configured properly
- [ ] `.env` file has correct permissions (600)
- [ ] Session domain set correctly
- [ ] Only institutional email domains allowed (optional)

## Need Help?

If you encounter issues:
1. Check backend logs: `storage/logs/laravel.log`
2. Check browser console for frontend errors
3. Verify all redirect URIs match exactly
4. Test with a different browser/incognito mode
5. Clear browser cache and cookies
