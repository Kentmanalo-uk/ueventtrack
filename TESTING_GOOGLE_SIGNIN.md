# Testing Google Sign-In - Quick Guide

## ✅ Changes Made

1. **Backend Route Fixed** - Added POST route for `/auth/google/callback`
2. **Client ID Updated** - New Client ID: `1030695005918-aaav99eu0h5mtmo6vpna0gbrtlf42m95`
3. **Axios Interceptor** - Added Bearer token support
4. **Backend Started** - Laravel server running on port 8000

## 🧪 Test Now

### Step 1: Verify Backend is Running
Open: http://localhost:8000/api/announcements/public

**Expected:** JSON response with announcements

### Step 2: Verify Frontend is Running
Open: http://localhost:3000

**Expected:** Homepage loads

### Step 3: Test Google Sign-In
1. Click "Sign in with Google" button
2. Google popup opens
3. Select your Google account
4. Authorize the app
5. Should redirect back and log you in

## 🔍 Current Status

**Backend:** ✅ Running on port 8000
**Frontend:** ✅ Running on port 3000
**Google Client ID:** ✅ Updated
**Routes:** ✅ Fixed

## ⚠️ Important: Google Cloud Console Setup

Make sure you've added these to your OAuth client in Google Cloud Console:

**Authorized JavaScript origins:**
```
http://localhost:3000
http://localhost:5173
```

**Authorized redirect URIs:**
```
http://localhost:3000
http://localhost:5173
```

Go to: https://console.cloud.google.com/apis/credentials

Click on Client ID: `1030695005918-aaav99eu0h5mtmo6vpna0gbrtlf42m95`

## 🐛 If You See Errors

### Error 405 (Method Not Allowed)
- ✅ FIXED - Added POST route

### Error 502 (Bad Gateway)
- Backend not running
- Restart: `cd backend && php artisan serve`

### Error "invalid_client"
- Client ID not in Google Console
- Create OAuth client at: https://console.cloud.google.com/apis/credentials

### Error "redirect_uri_mismatch"
- Add `http://localhost:3000` to authorized URIs in Google Console

### CORS Error
- Backend CORS not configured
- Check `config/cors.php`

## 📝 Test Checklist

- [ ] Backend running: http://localhost:8000
- [ ] Frontend running: http://localhost:3000
- [ ] Can see homepage
- [ ] Click "Sign in with Google"
- [ ] Google popup opens
- [ ] Can select account
- [ ] Gets redirected back
- [ ] Logged in successfully

## 🎯 Success Indicators

✅ No console errors
✅ Google popup opens
✅ User info received
✅ Token saved to localStorage
✅ Redirected to dashboard
✅ User name displayed

## 🔧 Quick Commands

**Start Backend:**
```bash
cd d:\Ueventtrack\Ueventtrack_2\backend
php artisan serve
```

**Start Frontend:**
```bash
cd d:\Ueventtrack\Ueventtrack_2\frontend
npm run dev
```

**Check Backend Logs:**
```bash
cd d:\Ueventtrack\Ueventtrack_2\backend
tail -f storage/logs/laravel.log
```

**Clear Browser Cache:**
- Press: Ctrl+Shift+Delete
- Clear cookies and cached files

## 🚀 Ready to Test!

Everything is set up. Try signing in with Google now!

If it works: 🎉 Congrats!
If not: Share the error message and I'll help fix it.
