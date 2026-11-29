# ✅ Mobile Google OAuth Fixed

## Problem
Custom scheme `com.emnl2004.USG_app://redirect` can't be added to Web OAuth client.

## Solution
Use **Expo's Auth Proxy** which provides HTTPS redirect URIs.

## Changes Made

### 1. Updated Mobile App (USG_app/App.jsx)
Changed from custom scheme to Expo's proxy:

**Before:**
```javascript
const redirectUri = AuthSession.makeRedirectUri({
  scheme: 'com.emnl2004.USG_app',
  path: 'redirect'
});
```

**After:**
```javascript
const redirectUri = AuthSession.makeRedirectUri({
  useProxy: true, // Uses https://auth.expo.io
});
```

### 2. Add Redirect URI to Google Console

Go to: https://console.cloud.google.com/apis/credentials

Click on: `1030695005918-aaav99eu0h5mtmo6vpna0gbrtlf42m95`

**Add this to "Authorized redirect URIs":**
```
https://auth.expo.io/@emnl1215s-team/uevent
```

**Save and wait 5 minutes.**

## How It Works Now

1. User clicks "Sign up with Google"
2. App redirects to Google via Expo's proxy
3. User authorizes
4. Google redirects to: `https://auth.expo.io/@emnl1215s-team/uevent`
5. Expo's proxy redirects back to your app
6. App receives the token
7. User is logged in!

## Testing

1. **Restart Expo:**
   ```bash
   npm start
   ```

2. **Reload app** on your device

3. **Click "Sign up with Google"**

4. **Should work!** ✅

## Expected Redirect URI

The app will now use:
```
https://auth.expo.io/@emnl1215s-team/uevent
```

This is based on your `app.json`:
- **owner:** `emnl1215s-team`
- **slug:** `uevent`

## Google Console Setup

**Your Web OAuth Client should have:**

**Authorized JavaScript origins:**
```
http://localhost:3000
http://localhost:5173
https://ueventtrack.online
https://auth.expo.io
```

**Authorized redirect URIs:**
```
http://localhost:3000
http://localhost:5173
https://ueventtrack.online
https://auth.expo.io
https://auth.expo.io/@emnl1215s-team/uevent  ← ADD THIS
```

## Why This Solution?

✅ **Works with Expo Go** - No need for custom dev builds
✅ **Uses HTTPS** - Google accepts it
✅ **Easier setup** - No SHA-1 fingerprints needed
✅ **Same Client ID** - Use the same Web client for both web and mobile

## For Production (Standalone Build)

When you build standalone app with EAS:

1. **Keep using Expo proxy** - It works in production too
2. **OR switch to custom scheme** - But you'll need Android OAuth client with SHA-1

For now, Expo proxy is the easiest solution!

## Troubleshooting

### "redirect_uri_mismatch" error?
- Make sure you added: `https://auth.expo.io/@emnl1215s-team/uevent`
- Wait 5 minutes after saving
- Check owner and slug match your app.json

### "Invalid request" error?
- Restart the Expo dev server
- Clear app cache
- Reload the app

### Wrong redirect URI?
Check your app.json:
```json
{
  "expo": {
    "owner": "emnl1215s-team",  ← This
    "slug": "uevent"              ← And this
  }
}
```

Should generate: `https://auth.expo.io/@emnl1215s-team/uevent`

## Success Indicators

✅ No "invalid_request" error
✅ Google popup opens
✅ Can select account
✅ Redirects back to app
✅ Account created as **Student**
✅ User logged in

## Summary

**Before:** Custom scheme → ❌ Google rejects it
**After:** Expo proxy (HTTPS) → ✅ Google accepts it

Just add `https://auth.expo.io/@emnl1215s-team/uevent` to Google Console and you're done!
