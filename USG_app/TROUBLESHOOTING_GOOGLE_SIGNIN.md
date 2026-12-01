# 🔧 Troubleshooting Google Sign-In Authorization Blocked

## Common Issue: "Authorization Blocked" or "Access Denied"

If you're seeing authorization blocked when trying to sign in with Google, here are the most common causes and solutions:

---

## ✅ Solution 1: Configure OAuth Consent Screen

**Problem**: Google blocks apps that haven't configured the OAuth consent screen properly.

**Solution**:

1. Go to [Google Cloud Console](https://console.cloud.google.com/)
2. Select your project
3. Go to **APIs & Services** → **OAuth consent screen**
4. Configure the following:

### User Type
- Select: **External** (allows any Google account)
- Click **CREATE**

### App Information
- **App name**: `U-EventTrack`
- **User support email**: Your email
- **App logo**: (optional) Upload your app logo
- **Application home page**: Leave blank or use `https://ueventtrack.online`
- **Authorized domains**: 
  - Add: `ueventtrack.online`
  - Add: `expo.dev` (for Expo auth proxy)
- **Developer contact email**: Your email

Click **SAVE AND CONTINUE**

### Scopes
- Click **ADD OR REMOVE SCOPES**
- Select these scopes:
  - `openid`
  - `profile`
  - `email`
  - `.../auth/userinfo.email`
  - `.../auth/userinfo.profile`
- Click **UPDATE** → **SAVE AND CONTINUE**

### Test Users (if app is in Testing mode)
- **Important**: If your app is in "Testing" mode, you MUST add test users
- Click **+ ADD USERS**
- Add the email addresses of users who should be able to sign in
- OR switch to "Production" mode (see Solution 2)

Click **SAVE AND CONTINUE**

---

## ✅ Solution 2: Publish Your App (Recommended)

**Problem**: Apps in "Testing" mode only allow whitelisted test users.

**Solution**:

1. Go to **APIs & Services** → **OAuth consent screen**
2. Under **Publishing status**, you'll see "Testing"
3. Click **PUBLISH APP**
4. Confirm the dialog

**Result**: Now ANY user with a Google account can sign in (up to 100,000 users before needing verification)

⚠️ **Note**: You may see a warning about verification. You can ignore this for internal apps with <100k users.

---

## ✅ Solution 3: Verify Redirect URI

**Problem**: Redirect URI mismatch between your app and Google Cloud Console.

**Current Redirect URI** (from your app):
```
https://auth.expo.io/@emnl1215s-team/uevent
```

**Solution**:

1. Go to **APIs & Services** → **Credentials**
2. Click on your **Web Client ID**: `1030695005918-aaav99eu0h5mtmo6vpna0gbrtlf42m95...`
3. Under **Authorized redirect URIs**, add:
   ```
   https://auth.expo.io/@emnl1215s-team/uevent
   ```
4. Click **SAVE**

---

## ✅ Solution 4: Enable Google+ API (Legacy)

**Problem**: Some Google OAuth configurations require the Google+ API to be enabled.

**Solution**:

1. Go to **APIs & Services** → **Library**
2. Search for: `Google+ API`
3. Click **ENABLE**

**OR** (Preferred):

1. Search for: `People API`
2. Click **ENABLE**

---

## ✅ Solution 5: Check Your Authorized Domains

**Problem**: Expo's auth proxy domain is not authorized.

**Solution**:

1. Go to **APIs & Services** → **OAuth consent screen**
2. Under **Authorized domains**, make sure you have:
   - `expo.dev`
   - `ueventtrack.online`
3. Click **SAVE**

---

## 🔍 How to Test

After making changes:

1. **Wait 5 minutes** for Google's servers to update
2. **Clear app data** on your test device:
   - Settings → Apps → U-EventTrack → Storage → Clear Data
3. **Reinstall the app**
4. Try signing in again

---

## 📱 Testing Checklist

Run through this checklist:

```
[ ] OAuth Consent Screen configured
[ ] App published (or test users added if in Testing mode)
[ ] Web Client ID created
[ ] Redirect URI added: https://auth.expo.io/@emnl1215s-team/uevent
[ ] Authorized domains include: expo.dev
[ ] Scopes include: openid, profile, email
[ ] People API enabled
[ ] Waited 5 minutes after changes
[ ] Cleared app data / reinstalled
```

---

## 🐛 Still Not Working? Check These:

### Error: "Access blocked: This app's request is invalid"

**Cause**: OAuth consent screen not configured

**Fix**: Complete OAuth consent screen setup (Solution 1)

---

### Error: "redirect_uri_mismatch"

**Cause**: Redirect URI not registered

**Fix**: Add `https://auth.expo.io/@emnl1215s-team/uevent` to Web Client ID authorized redirect URIs

---

### Error: "403: access_denied"

**Cause**: App is in Testing mode and user is not a test user

**Fix**: Either:
- Add the user as a test user, OR
- Publish the app (Solution 2)

---

### Error: "This app is blocked"

**Cause**: Google marked your app as unsafe (rare)

**Fix**:
1. Go to OAuth consent screen
2. Click **SUBMIT FOR VERIFICATION** (if needed)
3. OR click the "Advanced" link on the error page and proceed (for testing)

---

## 🎯 Quick Fix Command (Most Common Solution)

The most common issue is the app being in Testing mode. Here's the quick fix:

**Go to**: [OAuth Consent Screen](https://console.cloud.google.com/apis/credentials/consent)

**Click**: `PUBLISH APP`

**Done!** ✅

---

## 📋 Your Current Configuration

**Package Name**: `com.emnl2004.USG_app`
**Web Client ID**: `1030695005918-aaav99eu0h5mtmo6vpna0gbrtlf42m95.apps.googleusercontent.com`
**Expo Owner**: `emnl1215s-team`
**Expo Slug**: `uevent`
**Expected Redirect URI**: `https://auth.expo.io/@emnl1215s-team/uevent`

---

## 🔗 Direct Links

- [OAuth Consent Screen](https://console.cloud.google.com/apis/credentials/consent)
- [Credentials](https://console.cloud.google.com/apis/credentials)
- [API Library](https://console.cloud.google.com/apis/library)

---

## 🆘 Get More Debug Info

Add this to your app to see detailed error messages:

**Edit `App.jsx`**, find the `handleGoogleSignIn` function and add logging:

```javascript
const handleGoogleSignIn = async () => {
  try {
    console.log('=== Google Sign-In Debug ===');
    console.log('Redirect URI:', redirectUri);
    console.log('Request:', request);
    console.log('===========================');
    
    const result = await promptAsync();
    console.log('Result:', result);
    
    if (result.type !== 'success') {
      console.error('Sign-in failed:', result);
      Alert.alert('Debug Info', JSON.stringify(result, null, 2));
    }
  } catch (error) {
    console.error('Error:', error);
    Alert.alert('Error', error.message);
  }
};
```

Then check the console logs when testing.

---

**Last Updated**: January 2025
