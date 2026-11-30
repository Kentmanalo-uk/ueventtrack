# Google Sign-In Configuration for APK Build

## Overview
This guide explains how to configure Google Sign-In to work in your production APK build of U-EventTrack mobile app.

---

## Prerequisites
- Google Cloud Console project already created
- OAuth 2.0 credentials configured
- Android app package name: (check your `app.json`)

---

## Step 1: Get Your App's SHA-1 Certificate Fingerprint

### For Debug Build (Testing)
```bash
cd android
./gradlew signingReport
```

Look for the **SHA-1** under `Variant: debug` → `Config: debug`

Example output:
```
SHA-1: A1:B2:C3:D4:E5:F6:G7:H8:I9:J0:K1:L2:M3:N4:O5:P6:Q7:R8:S9:T0
```

### For Production Build (Release APK)
You need the SHA-1 of your **release keystore**.

If you're using EAS Build, get it from:
```bash
eas credentials
```

Select your project → Android → Keystore → View

Or if you have your own keystore:
```bash
keytool -list -v -keystore path/to/your-release-key.keystore -alias your-key-alias
```

---

## Step 2: Add SHA-1 to Google Cloud Console

1. Go to [Google Cloud Console](https://console.cloud.google.com/)
2. Select your project (or create one)
3. Navigate to **APIs & Services** → **Credentials**
4. Click on your OAuth 2.0 Client ID (or create new)
5. Under **Android** section, click **+ Add Fingerprint**
6. Paste your **SHA-1 fingerprint**
7. Add your **Package name** (e.g., `com.yourcompany.ueventtrack`)
8. Click **Save**

**Important**: Add BOTH debug and release SHA-1 fingerprints!

---

## Step 3: Configure OAuth Consent Screen

1. In Google Cloud Console → **APIs & Services** → **OAuth consent screen**
2. Configure these settings:
   - **App name**: U-EventTrack
   - **User support email**: Your email
   - **App logo**: Upload USG logo (optional)
   - **Developer contact email**: Your email
3. Add **Scopes**:
   - `openid`
   - `email`
   - `profile`
4. Under **Test users** (for testing phase):
   - Add email addresses of users who can test the app
   - Students and officers who will use the app
5. Click **Save and Continue**

---

## Step 4: Get Your OAuth Client IDs

You need **TWO** OAuth Client IDs:

### 1. Web Client ID (for backend authentication)
- Type: **Web application**
- Used by your backend to verify tokens
- Already configured in your backend `.env`:
  ```
  GOOGLE_CLIENT_ID=1030695005918-aaav99eu0h5mtmo6vpna0gbrtlf42m95
  ```

### 2. Android Client ID
- Type: **Android**
- Package name: Your app's package (e.g., `com.yourcompany.ueventtrack`)
- SHA-1: Your release keystore SHA-1

---

## Step 5: Update Mobile App Configuration

### Option A: Using `app.json` (Expo Go)
Add to your `USG_app/app.json`:

```json
{
  "expo": {
    "android": {
      "package": "com.yourcompany.ueventtrack",
      "googleServicesFile": "./google-services.json",
      "config": {
        "googleSignIn": {
          "apiKey": "YOUR_ANDROID_API_KEY",
          "certificateHash": "YOUR_SHA1_FINGERPRINT"
        }
      }
    }
  }
}
```

### Option B: Using Environment Variables
Create `USG_app/.env`:

```env
# Google Sign-In Configuration
EXPO_PUBLIC_GOOGLE_WEB_CLIENT_ID=1030695005918-aaav99eu0h5mtmo6vpna0gbrtlf42m95
EXPO_PUBLIC_GOOGLE_ANDROID_CLIENT_ID=YOUR_ANDROID_CLIENT_ID_HERE
EXPO_PUBLIC_API_URL=https://ueventtrack.online/api
```

Then update your `App.jsx` or auth configuration to use these:

```javascript
const googleConfig = {
  webClientId: process.env.EXPO_PUBLIC_GOOGLE_WEB_CLIENT_ID,
  androidClientId: process.env.EXPO_PUBLIC_GOOGLE_ANDROID_CLIENT_ID,
  iosClientId: process.env.EXPO_PUBLIC_GOOGLE_IOS_CLIENT_ID, // If you add iOS later
};
```

---

## Step 6: Update Mobile App Code

If not already done, ensure your mobile app has Google Sign-In implemented:

```javascript
import * as Google from 'expo-auth-session/providers/google';
import * as WebBrowser from 'expo-web-browser';

WebBrowser.maybeCompleteAuthSession();

// In your component
const [request, response, promptAsync] = Google.useAuthRequest({
  androidClientId: 'YOUR_ANDROID_CLIENT_ID',
  webClientId: '1030695005918-aaav99eu0h5mtmo6vpna0gbrtlf42m95',
  expoClientId: 'YOUR_EXPO_CLIENT_ID', // For Expo Go testing
});

// Handle response
useEffect(() => {
  if (response?.type === 'success') {
    const { authentication } = response;
    // Send to your backend
    fetch('https://ueventtrack.online/api/auth/google/mobile', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        accessToken: authentication.accessToken,
        // ... other data
      }),
    });
  }
}, [response]);
```

---

## Step 7: Build Your APK

### Using EAS Build (Recommended)
```bash
cd USG_app
eas build --platform android --profile production
```

### Using Local Build
```bash
cd USG_app
expo prebuild
cd android
./gradlew assembleRelease
```

---

## Step 8: Test Your APK

1. Install the APK on a physical Android device
2. Try to sign in with Google
3. Use an email that's added in **Test users** (if still in testing mode)
4. Verify the sign-in flow works end-to-end

---

## Common Issues & Solutions

### Issue 1: "Sign in failed" or "Developer Error"
**Cause**: SHA-1 fingerprint mismatch
**Solution**: 
- Verify you added the correct SHA-1 for your release keystore
- Make sure package name matches exactly

### Issue 2: "This app is not verified"
**Cause**: OAuth consent screen not published or in testing mode
**Solution**:
- Add test users in Google Cloud Console
- Or publish the app (requires verification)

### Issue 3: "Invalid client" error
**Cause**: Wrong Client ID
**Solution**:
- Use the **Web Client ID** for backend authentication
- Use the **Android Client ID** for mobile app configuration

### Issue 4: Works in Expo Go but not in APK
**Cause**: Different signing keys
**Solution**:
- Expo Go uses Expo's signing key
- Production APK uses your release keystore
- Add BOTH SHA-1 fingerprints to Google Cloud Console

---

## Security Best Practices

1. **Never commit** OAuth client secrets to your repository
2. **Use environment variables** for sensitive configuration
3. **Validate tokens** on the backend before creating sessions
4. **Enable** 2-factor authentication for your Google Cloud account
5. **Monitor** API usage in Google Cloud Console
6. **Rotate credentials** periodically

---

## Production Checklist

Before releasing to production:

- [ ] Added release keystore SHA-1 to Google Cloud Console
- [ ] Configured OAuth consent screen
- [ ] Added authorized domains (ueventtrack.online)
- [ ] Tested Google Sign-In on physical device with APK
- [ ] Verified backend receives and validates tokens correctly
- [ ] Added test users or published OAuth consent screen
- [ ] Documented client IDs in secure location
- [ ] Set up monitoring for authentication failures

---

## Quick Reference

### Your Current Configuration
- **Backend OAuth Client ID**: `1030695005918-aaav99eu0h5mtmo6vpna0gbrtlf42m95`
- **Backend URL**: `https://ueventtrack.online/api`
- **Package Name**: Check your `app.json`
- **Android Client ID**: TO BE CREATED in Google Cloud Console

### Useful Links
- [Google Cloud Console](https://console.cloud.google.com/)
- [Expo Auth Session Docs](https://docs.expo.dev/versions/latest/sdk/auth-session/)
- [Google Sign-In for Android](https://developers.google.com/identity/sign-in/android/start-integrating)

---

## Support

If you encounter issues:
1. Check the error message in logcat: `adb logcat | grep -i google`
2. Verify credentials in Google Cloud Console
3. Test with a simple Google Sign-In first
4. Check backend logs for token validation errors

---

## Notes

- The OAuth client ID in your backend (1030695005918-...) is the **Web Client ID**
- You need to create a separate **Android Client ID** in Google Cloud Console
- Both IDs point to the same project but have different types
- The Web Client ID is used to verify tokens on the backend
- The Android Client ID is used by the mobile app to authenticate

