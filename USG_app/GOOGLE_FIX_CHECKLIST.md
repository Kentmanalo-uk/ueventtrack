# ✅ Google Sign-In Fix Checklist

## Your App Configuration

```
Owner:         emnl1215s-team
Slug:          uevent
Package:       com.emnl2004.USG_app
Web Client ID: 1030695005918-aaav99eu0h5mtmo6vpna0gbrtlf42m95.apps.googleusercontent.com
Redirect URI:  https://auth.expo.io/@emnl1215s-team/uevent
```

---

## 🎯 **Most Likely Fix: Publish Your App**

**The #1 reason for "Authorization blocked"**: Your app is in **Testing** mode.

### Quick Fix (2 minutes):

1. **Open**: [OAuth Consent Screen](https://console.cloud.google.com/apis/credentials/consent)
2. **Look for**: "Publishing status: Testing" 
3. **Click**: `PUBLISH APP` button
4. **Confirm** the dialog
5. ✅ **Done!**

After publishing, your app will work for **any Google account** (not just test users).

---

## 📋 Complete Checklist

Go through each step:

### ✅ Step 1: OAuth Consent Screen

**URL**: https://console.cloud.google.com/apis/credentials/consent

Check these settings:

```
[ ] User Type: External ✅
[ ] App name: U-EventTrack (or any name)
[ ] User support email: (your email)
[ ] Authorized domains:
    [ ] expo.dev
    [ ] ueventtrack.online
[ ] Scopes:
    [ ] openid
    [ ] email
    [ ] profile
[ ] Publishing status: PUBLISHED ⭐ (NOT "Testing")
```

**Most Important**: Make sure status is **PUBLISHED**, not "Testing"

---

### ✅ Step 2: Web Client ID

**URL**: https://console.cloud.google.com/apis/credentials

1. Find your Web Client ID: `1030695005918-aaav99eu0h5mtmo6vpna0gbrtlf42m95...`
2. Click on it to edit
3. Under **Authorized redirect URIs**, add:
   ```
   https://auth.expo.io/@emnl1215s-team/uevent
   ```
4. Click **SAVE**

---

### ✅ Step 3: Enable People API

**URL**: https://console.cloud.google.com/apis/library

```
[ ] Search for "People API"
[ ] Click ENABLE
```

---

### ✅ Step 4: Android Client ID (For APK Distribution)

**Only needed if you're distributing APK to students**

1. Get SHA-1 fingerprint:
   ```bash
   eas credentials
   ```
   (Select Android → preview → Keystore → Copy SHA-1)

2. **Create Android OAuth Client**:
   - Go to: https://console.cloud.google.com/apis/credentials
   - Click: **+ CREATE CREDENTIALS** → **OAuth client ID**
   - Type: **Android**
   - Package name: `com.emnl2004.USG_app`
   - SHA-1: (paste from step 1)
   - Click: **CREATE**

---

## 🧪 Testing

After making changes:

1. **Wait 5 minutes** (Google needs time to propagate changes)
2. **Test in your app**:
   - Expo Go: `expo start`
   - Development build: Install and test
   - Production APK: Rebuild with `eas build`

---

## 🐛 Common Errors & Solutions

### Error: "Access blocked: This app's request is invalid"

**Cause**: OAuth consent screen incomplete or not published

**Fix**: 
1. Complete OAuth consent screen setup
2. Click **PUBLISH APP**

---

### Error: "redirect_uri_mismatch"

**Cause**: Redirect URI not registered

**Fix**: Add this to your Web Client ID's Authorized redirect URIs:
```
https://auth.expo.io/@emnl1215s-team/uevent
```

---

### Error: "403: access_denied"

**Cause**: App in Testing mode and user not whitelisted

**Fix**: Click **PUBLISH APP** on OAuth consent screen

---

### Error: "Error 12501" (on Android APK)

**Cause**: Missing Android OAuth Client ID or wrong SHA-1

**Fix**: Create Android OAuth Client with correct SHA-1 fingerprint

---

## 🎯 Quick Test

After setup, test with this sequence:

1. Open your app (Expo Go or dev build)
2. Tap "Sign in with Google"
3. Select a Google account
4. Should redirect to Student Dashboard ✅

If you see errors, check the console logs for specific error codes.

---

## 📞 Still Blocked?

If you're still seeing "Authorization blocked" after publishing:

1. **Clear browser cache** (if testing in web browser)
2. **Wait 10 minutes** for DNS propagation
3. **Check this**: Go to OAuth consent screen and verify status shows "In production"
4. **Try incognito mode** to rule out cached credentials

---

## 🔗 Quick Links

- [OAuth Consent Screen](https://console.cloud.google.com/apis/credentials/consent) ⭐ **Start here**
- [Credentials](https://console.cloud.google.com/apis/credentials)
- [API Library](https://console.cloud.google.com/apis/library)
- [EAS Builds](https://expo.dev/accounts/emnl1215s-team/projects/uevent/builds)

---

## ✅ Success Criteria

Your setup is complete when:

```
✅ OAuth consent screen shows "In production" status
✅ Web Client ID has correct redirect URI
✅ You can sign in with ANY Google account (not just your own)
✅ App redirects to Student Dashboard after sign-in
✅ Backend creates user record in database
```

---

**Need Help?** See `TROUBLESHOOTING_GOOGLE_SIGNIN.md` for detailed debugging steps.

**Last Updated**: January 2025
