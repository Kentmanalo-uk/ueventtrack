# Google Sign-In Setup Guide

## Your Configuration

**Project Number:** `1030695005918`

**Client IDs:**
- Web Client: `1030695005918-aaav99eu0h5mtmo6vpna0gbrtlf42m95.apps.googleusercontent.com`
- Android Client: `1030695005918-mmtgvscrvaa61tvihoblntclt2tu5aud.apps.googleusercontent.com`

**App Configuration:**
- Package: `com.emnl2004.USG_app`
- SHA-1: `99:B5:D1:6F:E4:F1:62:A1:F1:7C:BC:E5:E7:A8:EF:A1:CF:75:94:7F`
- Redirect URI: `https://auth.expo.io/@emnl1215s-team/uevent`

**APK Download:**
```
https://expo.dev/artifacts/eas/V2wCvj_1KRn4R1M6eyUIoyDCwAb06dpCfPPYSY-cJ8c.apk
```

---

## Setup Steps (No Rebuild Needed)

### 1. Find Your Google Cloud Project

1. Go to: https://console.cloud.google.com
2. Click project dropdown at top
3. Find project with number: `1030695005918`
4. Select it

### 2. Configure OAuth Consent Screen

**Path:** APIs & Services → OAuth consent screen

1. Click **EDIT APP**
2. Fill in:
   - App name: `UEvent`
   - User support email: Your email
   - Authorized domains: `expo.io`
   - Developer contact: Your email
3. Click **SAVE AND CONTINUE**

4. **Scopes:**
   - Click **ADD OR REMOVE SCOPES**
   - Select: `userinfo.email`, `userinfo.profile`, `openid`
   - Click **UPDATE** → **SAVE AND CONTINUE**

5. **Test users:**
   - Click **+ ADD USERS**
   - Add your Gmail address(es)
   - Click **ADD** → **SAVE AND CONTINUE**

6. Click **BACK TO DASHBOARD**

### 3. Configure Web Client

**Path:** APIs & Services → Credentials

1. Find Web Client: `1030695005918-aaav99eu0h5mtmo6vpna0gbrtlf42m95`
2. Click **Edit** (pencil icon)
3. **Authorized redirect URIs:**
   - Click **+ ADD URI**
   - Add: `https://auth.expo.io/@emnl1215s-team/uevent`
4. Click **SAVE**

### 4. Enable APIs

**Path:** APIs & Services → Library

1. Search: `People API`
2. Click **ENABLE**

### 5. Wait 5 Minutes

Let Google propagate the changes.

### 6. Test

1. Clear app data: Settings → Apps → UEvent → Storage → Clear data
2. Open app
3. Tap "Sign In with Google"
4. Select test user email
5. Should work! ✅

---

## Troubleshooting

### "Access blocked: Authorization Error"
- **Fix:** Add your Gmail to test users in OAuth consent screen

### "Error 401: invalid_client"
- **Fix:** Make sure Web Client exists and has redirect URI configured

### "redirect_uri_mismatch"
- **Fix:** Add `https://auth.expo.io/@emnl1215s-team/uevent` to Web Client

### Still not working?
- Wait 10 minutes after configuration
- Clear app data before testing
- Make sure testing with the Gmail added as test user
- Check OAuth consent screen is complete (app name, emails filled)

---

## Important Notes

- **No rebuild needed** - Your existing APK will work after Google Cloud configuration
- **Test users only** - Only emails added to test users can sign in (up to 100)
- **Publishing** - For production, submit app for verification (not needed for testing)
- **Both clients needed** - Web Client for the app, Android Client for the SHA-1

---

**Last Updated:** November 30, 2026
