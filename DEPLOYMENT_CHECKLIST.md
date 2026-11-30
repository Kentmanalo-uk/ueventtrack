# Deployment Checklist for ueventtrack.online

## ⚠️ Before Deployment

### Google OAuth Configuration
- [ ] Go to https://console.cloud.google.com/apis/credentials?project=uevent-512603
- [ ] Click on Web OAuth client (`1030695005918-aaav99eu0h5mtmo6vpna0gbrtlf42m95`)
- [ ] Add these **Authorized redirect URIs**:
  - [ ] `https://ueventtrack.online/api/auth/google/callback`
  - [ ] `https://ueventtrack.online/auth/google/callback`
- [ ] Add these **Authorized JavaScript origins**:
  - [ ] `https://ueventtrack.online`
- [ ] Copy the **Client secret** (you'll need it for backend .env)
- [ ] Save changes
- [ ] Wait 5-10 minutes for changes to propagate

### OAuth Consent Screen
Choose ONE option:

**Option A: Publish App (Recommended for public access)**
- [ ] Go to OAuth consent screen
- [ ] Click "PUBLISH APP"
- [ ] Submit for Google verification (takes 1-7 days)
- [ ] **Anyone** can sign in after verification

**Option B: Testing Mode (Quick launch, limited users)**
- [ ] Keep in "Testing" mode
- [ ] Add all users as "Test users" (max 100)
- [ ] **Only test users** can sign in
- [ ] Good for internal/institutional use

## 📦 Backend Deployment

### 1. Update Production .env
On your production server, update `.env`:

```env
APP_URL=https://ueventtrack.online
APP_ENV=production
APP_DEBUG=false

GOOGLE_CLIENT_ID=1030695005918-aaav99eu0h5mtmo6vpna0gbrtlf42m95.apps.googleusercontent.com
GOOGLE_CLIENT_SECRET=paste-your-client-secret-here
GOOGLE_REDIRECT_URI=https://ueventtrack.online/api/auth/google/callback

SESSION_DOMAIN=.ueventtrack.online
SANCTUM_STATEFUL_DOMAINS=ueventtrack.online
```

### 2. Deploy Backend
```bash
cd /path/to/backend

# Install dependencies
composer install --no-dev --optimize-autoloader

# Cache everything
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Run migrations
php artisan migrate --force

# Link storage
php artisan storage:link
```

## 🎨 Frontend Deployment

### 1. Build Frontend
```bash
cd frontend

# Install dependencies
npm install

# Build for production (uses .env.production automatically)
npm run build
```

### 2. Deploy Frontend
- [ ] Upload `dist` folder to your web server
- [ ] Configure web server to point to `dist` folder
- [ ] Set up HTTPS/SSL certificate
- [ ] Configure SPA routing (all routes should serve index.html)

## 📱 Mobile App

**No changes needed!** Mobile app will work automatically with production backend.

Just make sure:
- [ ] Mobile app API endpoint points to production: `https://ueventtrack.online/api`
- [ ] Update this in your mobile app config if needed

## ✅ Testing

### Test Web Sign-In (Admin/Officer)
1. [ ] Go to https://ueventtrack.online
2. [ ] Click "Sign in with Google"
3. [ ] Sign in with admin/officer Google account
4. [ ] Verify successful sign-in
5. [ ] Check user role is correct

### Test Mobile Sign-In (Student)
1. [ ] Open mobile app
2. [ ] Click "Sign in with Google"
3. [ ] Sign in with student Google account
4. [ ] Verify successful sign-in

### Test Role Restrictions
- [ ] Try signing in with student account on web → Should be blocked
- [ ] Try signing in with admin account on web → Should work ✅
- [ ] Try signing in with officer account on web → Should work ✅

## 🔧 If Something Goes Wrong

### Error: "redirect_uri_mismatch"
**Fix**: Go back to Google Cloud Console and add the exact redirect URI

### Error: "Access blocked: This app's request is invalid"
**Fix**: Either publish your app OR add user as test user in OAuth consent screen

### Error: "invalid_client"
**Fix**: Double-check your Client ID and Client Secret in .env file

### Web users can't sign in
**Fix**: Check these:
1. OAuth app is published OR users added as test users
2. Redirect URIs are correct in Google Console
3. HTTPS is working properly
4. Backend .env has correct GOOGLE_CLIENT_SECRET

### Mobile users can't sign in
**Fix**: Check these:
1. Android OAuth client exists with correct package name and SHA-1
2. Backend route `/api/auth/google/mobile` is accessible
3. Mobile app has correct API URL

## 📝 Important URLs

| Resource | URL |
|----------|-----|
| Google Cloud Console | https://console.cloud.google.com/apis/credentials?project=uevent-512603 |
| OAuth Consent Screen | https://console.cloud.google.com/apis/credentials/consent?project=uevent-512603 |
| Production Frontend | https://ueventtrack.online |
| Production Backend API | https://ueventtrack.online/api |
| Backend Logs | `storage/logs/laravel.log` |

## 🎉 After Successful Deployment

- [ ] Test all sign-in flows (admin, officer, student)
- [ ] Verify email domain restrictions work
- [ ] Test profile editing, password change
- [ ] Test event creation and management
- [ ] Test attendance tracking with QR codes
- [ ] Monitor backend logs for any errors

## 🔐 Security Reminder

- **Never commit** `.env` files to git
- Keep `GOOGLE_CLIENT_SECRET` private
- Use strong `APP_KEY` in production
- Keep `APP_DEBUG=false` in production
- Use HTTPS everywhere
- Regularly update dependencies

---

**Need the Google Client Secret?**
1. Go to: https://console.cloud.google.com/apis/credentials?project=uevent-512603
2. Click on your Web OAuth client
3. The Client secret is shown there
4. Copy and paste it into your production `.env` file
