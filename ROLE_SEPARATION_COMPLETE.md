# ✅ Role Separation Complete

## Overview
Separated Google Sign-In by platform:
- **Web (Frontend)** → Creates **Officers/Admins**
- **Mobile (USG_app)** → Creates **Students**

## Changes Made

### 1. Backend Routes (api.php)

**Web Login (Officers/Admins):**
```php
POST /api/auth/google/callback  // Creates officers
POST /api/auth/google           // Creates officers
```

**Mobile App Login (Students):**
```php
POST /api/auth/google/mobile    // Creates students
```

### 2. GoogleAuthController.php

**Two Separate Methods:**

#### `handleMobileGoogleSignIn()` - For WEB
- Creates users with **role = 'officer'**
- Checks if user is admin/officer before allowing login
- Rejects students with error message
- Logs: "New officer registered via Google (Web)"

#### `handleMobileAppGoogleSignIn()` - For MOBILE APP
- Creates users with **role = 'student'**
- Allows all users to login
- Logs: "New student registered via Google (Mobile App)"

### 3. Mobile App (USG_app/App.jsx)
- Changed endpoint from `/auth/google` to `/auth/google/mobile`
- Now creates students when registering via mobile

### 4. CSRF Exception (bootstrap/app.php)
- Added `/api/auth/google/mobile` to CSRF exceptions

## How It Works Now

### Web Login Flow:
1. User clicks "Sign in with Google" on web
2. Google authenticates user
3. Frontend sends to: `POST /api/auth/google/callback`
4. Backend creates user with **role = 'officer'**
5. If existing user is student → **Access denied**
6. User gets admin/officer dashboard

### Mobile App Login Flow:
1. User clicks "Sign in with Google" on mobile
2. Google authenticates user
3. Mobile sends to: `POST /api/auth/google/mobile`
4. Backend creates user with **role = 'student'**
5. User gets student dashboard

## Role Access Control

### Web (Frontend):
✅ **Admin** - Full access
✅ **Officer** - Full access
❌ **Student** - Blocked with message: "Access denied. This login is for admins and officers only. Students should use the mobile app."

### Mobile (USG_app):
✅ **Student** - Full access
✅ **Admin** - Can also use mobile if needed
✅ **Officer** - Can also use mobile if needed

## Testing

### Test Web Login:
1. Go to: http://localhost:3000
2. Click "Sign in with Google"
3. Sign in with new Google account
4. ✅ Account created as **Officer**
5. ✅ Redirected to admin dashboard

### Test Mobile Login:
1. Open mobile app
2. Click "Sign up with Google"
3. Sign in with new Google account  
4. ✅ Account created as **Student**
5. ✅ Redirected to student dashboard

### Test Student Trying Web:
1. Create student account via mobile first
2. Try to login on web with same account
3. ❌ **Error:** "Access denied. This login is for admins and officers only..."

## Error Messages

### Web - Student Trying to Login:
```json
{
  "success": false,
  "message": "Access denied. This login is for admins and officers only. Students should use the mobile app."
}
```

### Mobile - Domain Not Allowed:
```json
{
  "success": false,
  "message": "Only institutional email addresses are allowed."
}
```

### Both - Archived Account:
```json
{
  "success": false,
  "message": "This account has been archived."
}
```

## Default Roles

| Platform | Sign Up Method | Default Role | Can Access |
|----------|----------------|--------------|------------|
| Web | Google Sign-In | **Officer** | Admin Dashboard |
| Web | Email/Password | **Officer** | Admin Dashboard |
| Mobile | Google Sign-In | **Student** | Student Dashboard |
| Mobile | Registration | **Student** | Student Dashboard |

## Allowed Email Domains

Both platforms accept:
- `@mindoro.edu.ph`
- `@minsu.edu.ph`
- `@gmail.com`

## Audit Logs

The system logs all Google sign-ins:

**Web:**
```
New officer registered via Google (Web): user@gmail.com
```

**Mobile:**
```
New student registered via Google (Mobile App): student@gmail.com
```

**Account Linking:**
```
Linked Google account: user@gmail.com
Linked Google account (Mobile App): student@gmail.com
```

## Security

✅ **Role-based access control** - Students can't access admin panel
✅ **Platform separation** - Different endpoints for web vs mobile
✅ **Email domain whitelist** - Only institutional emails allowed
✅ **Archived account check** - Blocked users can't sign in
✅ **Audit logging** - All actions are logged

## Migration Path

### Existing Students Who Created Web Accounts:
If a student previously created an account on web (before this change), they will have **role = 'student'** and will be blocked from web login. They should:
1. Use the mobile app instead
2. OR ask admin to change their role to 'officer' if they need web access

### Admins/Officers Using Mobile:
They can still use the mobile app. Their role won't change.

## Summary

✅ **Web** = Officers/Admins only
✅ **Mobile** = Students (primarily)
✅ **Role enforcement** = Students blocked from web
✅ **Separate endpoints** = `/callback` for web, `/mobile` for app
✅ **Audit logs** = Track who signs in where

🎉 **Done!** Web is for admin/officers, Mobile is for students!
