# ✅ Google OAuth Setup Checklist

## Your New Client ID
```
1030695005918-aaav99eu0h5mtmo6vpna0gbrtlf42m95.apps.googleusercontent.com
```

## Status
✅ Client ID updated in frontend (.env)
✅ Client ID updated in mobile app (App.jsx)

## Next Steps - Verify Google Cloud Console Settings

### 1. Check Authorized JavaScript Origins
Go to: https://console.cloud.google.com/apis/credentials

Click on your OAuth client: `1030695005918-aaav99eu0h5mtmo6vpna0gbrtlf42m95`

**Authorized JavaScript origins** should include:
```
http://localhost:5173
http://localhost:3000
https://ueventtrack.online
https://auth.expo.io
```

### 2. Check Authorized Redirect URIs
**Authorized redirect URIs** should include:
```
http://localhost:5173
http://localhost:3000
https://ueventtrack.online
https://auth.expo.io
```

### 3. Check OAuth Consent Screen
Go to: https://console.cloud.google.com/apis/credentials/consent

**Verify:**
- App name: U-EventTrack (or similar)
- Status: Testing (OK for development)
- Scopes include:
  - userinfo.email
  - userinfo.profile
  - openid

### 4. Check Test Users
If app is in "Testing" status, add your email:
- Go to OAuth consent screen
- Scroll to "Test users"
- Add your Gmail address

## Testing Instructions

### Test Frontend (Web)

1. **Restart the dev server:**
   ```bash
   cd d:\Ueventtrack\Ueventtrack_2\frontend
   npm run dev
   ```

2. **Open browser:**
   ```
   http://localhost:5173
   ```

3. **Click "Sign in with Google"**

4. **Expected behavior:**
   - Google login popup appears
   - Select your account
   - App requests permissions
   - Redirects back to app
   - You're logged in!

### Test Mobile App

1. **Restart Expo:**
   ```bash
   cd d:\Ueventtrack\Ueventtrack_2\USG_app
   npm start
   ```

2. **Open on physical device** (not emulator)

3. **Click "Sign up with Google"**

4. **Expected behavior:**
   - Browser opens with Google login
   - Select your account
   - Redirects back to app
   - You're logged in!

## Troubleshooting

### ❌ Error: "invalid_client"
**Cause:** Client ID not found
**Fix:** 
- Double-check the Client ID in `.env` file
- Make sure no extra spaces
- Restart dev server

### ❌ Error: "redirect_uri_mismatch"
**Cause:** URL not in authorized list
**Fix:**
- Add `http://localhost:5173` to both JavaScript origins AND redirect URIs
- Must be exact match (including http://, port)
- Wait 5 minutes after changing

### ❌ Error: "access_denied"
**Cause:** Not a test user, or app not approved
**Fix:**
- Add your email as test user in OAuth consent screen
- OR publish the app (move from Testing to Production)

### ❌ Popup blocked
**Cause:** Browser blocking popups
**Fix:**
- Allow popups for localhost
- Chrome: Click icon in address bar

### ❌ "Cannot read properties of undefined"
**Cause:** `.env` file not loaded
**Fix:**
- Restart dev server: `npm run dev`
- Check `.env` file exists in `frontend/` folder

## Verification Commands

**Check if .env is loaded:**
```bash
cd d:\Ueventtrack\Ueventtrack_2\frontend
cat .env
```

**Expected output:**
```
VITE_API_URL=http://localhost:8000/api
VITE_GOOGLE_CLIENT_ID=1030695005918-aaav99eu0h5mtmo6vpna0gbrtlf42m95.apps.googleusercontent.com
```

## Final Checklist Before Testing

- [ ] Client ID updated in `frontend/.env`
- [ ] Client ID updated in `USG_app/App.jsx`
- [ ] Authorized JavaScript origins added in Google Console
- [ ] Authorized redirect URIs added in Google Console
- [ ] Your email added as test user (if in Testing mode)
- [ ] Dev server restarted
- [ ] Browser cache cleared (Ctrl+Shift+Delete)

## Success Criteria

✅ **Frontend Web:** Can sign in with Google and see dashboard
✅ **Mobile App:** Can sign in with Google and see dashboard
✅ **Backend:** User created in database with google_id
✅ **No errors in console**

## Need Help?

If still not working:
1. Share screenshot of the error
2. Share screenshot of Google Console → Credentials page
3. Check browser console (F12) for errors
4. Check Laravel logs: `backend/storage/logs/laravel.log`

---

## Quick Links

- **Google Cloud Console:** https://console.cloud.google.com/
- **Your Credentials:** https://console.cloud.google.com/apis/credentials
- **OAuth Consent Screen:** https://console.cloud.google.com/apis/credentials/consent
- **Frontend .env:** `d:\Ueventtrack\Ueventtrack_2\frontend\.env`
- **Mobile App config:** `d:\Ueventtrack\Ueventtrack_2\USG_app\App.jsx`
