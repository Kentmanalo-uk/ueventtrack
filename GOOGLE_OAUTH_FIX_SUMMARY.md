# Google OAuth Fix Summary

## ✅ Fixed Issues

### 1. Backend Configuration
- **Updated `.env`**: Added proper Google Client ID
  ```env
  GOOGLE_CLIENT_ID=1030695005918-aaav99eu0h5mtmo6vpna0gbrtlf42m95.apps.googleusercontent.com
  ```

### 2. Admin/Officer Sign-In on Web
- **Fixed `GoogleAuthController.php`**: Changed role check logic to allow admin and officer sign-ins
- **Before**: Checked if role is in `['admin', 'officer']`  
- **After**: Only blocks students explicitly - allows ALL other roles including admin
  
  ```php
  // Block students from web login - they should use mobile app
  // Allow admin and officer roles
  if ($user->role === 'student') {
      return response()->json([
          'success' => false,
          'message' => 'Student accounts should use the mobile app...'
      ], 403);
  }
  ```

### 3. Better Error Logging
- Added stack trace logging for debugging
- Error messages now include exception details when `APP_DEBUG=true`

### 4. Backend Server
- Started Laravel backend server on `http://localhost:8000`

## How Google OAuth Works Now

### Web Application (Frontend)
- **Endpoint**: `POST /api/auth/google/callback`
- **Controller Method**: `GoogleAuthController@handleMobileGoogleSignIn`
- **Creates**: Officer accounts by default
- **Allows**: 
  - ✅ Admin (existing accounts can link Google)
  - ✅ Officer (new and existing)
  - ❌ Student (blocked - must use mobile app)

### Mobile Application
- **Endpoint**: `POST /api/auth/google/mobile`
- **Controller Method**: `GoogleAuthController@handleMobileAppGoogleSignIn`
- **Creates**: Student accounts by default
- **Allows**: 
  - ✅ Student (mobile app only)

## User Flow

### Admin Sign-In (Web)
1. Admin clicks "Sign in with Google" on web
2. Google OAuth redirects back to web
3. Backend checks if email exists:
   - **If exists as admin**: Links Google account, allows sign-in ✅
   - **If new email**: Creates as officer (you can manually upgrade to admin)
4. Returns token and user data

### Officer Sign-In (Web)
1. Officer clicks "Sign in with Google"
2. Backend creates officer account if new, or links existing
3. Returns token and user data

### Student Sign-In (Web)
1. Student clicks "Sign in with Google" on web
2. Backend detects student role
3. **Blocks access** with message: "Student accounts should use the mobile app"

### Student Sign-In (Mobile)
1. Student uses mobile app
2. Backend creates student account if new
3. Returns token and allows access

## Testing Checklist

- [ ] Admin can sign in with Google on web
- [ ] Officer can sign in with Google on web  
- [ ] New users are created as officers on web
- [ ] Students are blocked from web sign-in
- [ ] Students can sign in on mobile app
- [ ] Existing accounts can link Google successfully

## Next Steps

1. **Test admin sign-in** on web application
2. **If you get 500 error**: Check backend logs at `backend/storage/logs/laravel.log`
3. **If you get 400/401 error**: Verify Google OAuth client configuration
4. **To create first admin**:
   ```sql
   UPDATE users SET role = 'admin' WHERE email = 'your-email@domain.com';
   ```

## Google Cloud Console Setup

Make sure your OAuth client has these redirect URIs:
- Web: `http://localhost:8000/api/auth/google/callback`
- Production Web: `https://yourdomain.com/api/auth/google/callback`
- Mobile (Expo): `https://auth.expo.io/@emnl1215s-team/uevent`

## Allowed Email Domains

Currently accepting:
- `mindoro.edu.ph`
- `minsu.edu.ph`
- `gmail.com`

To restrict to institutional emails only, remove `gmail.com` from the domain check in `GoogleAuthController.php`.
