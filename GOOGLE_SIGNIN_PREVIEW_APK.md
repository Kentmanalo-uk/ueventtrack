# Google Sign-In Configuration for Preview APK

## Overview
This guide is for building a **preview/development APK** that you can quickly test on devices without full production setup.

---

## Quick Setup for Preview APK

### Step 1: Build Preview APK with EAS

```bash
cd USG_app
eas build --profile preview --platform android
```

This creates a development build that you can install on devices.

---

### Step 2: Get SHA-1 from EAS Preview Build

After building, get the SHA-1:

```bash
eas credentials
```

Select:
- Your project
- Android
- Keystore
- View keystore

Copy the **SHA-1 fingerprint** shown.

---

### Step 3: Add SHA-1 to Google Cloud Console

1. Go to [Google Cloud Console](https://console.cloud.google.com/)
2. Navigate to **APIs & Services** → **Credentials**
3. Find your existing OAuth 2.0 Client ID or create new **Android** type
4. Click **+ Add Fingerprint**
5. Paste the SHA-1 from EAS
6. Add package name (from your `app.json`, e.g., `com.ueventtrack.app`)
7. Click **Save**

---

### Step 4: Configure Your Mobile App

Update your `USG_app/app.json`:

```json
{
  "expo": {
    "android": {
      "package": "com.ueventtrack.app",
      "googleServicesFile": "./google-services.json"
    }
  }
}
```

Create or update `USG_app/.env`:

```env
EXPO_PUBLIC_GOOGLE_WEB_CLIENT_ID=1030695005918-aaav99eu0h5mtmo6vpna0gbrtlf42m95
EXPO_PUBLIC_API_URL=https://ueventtrack.online/api
```

---

### Step 5: Implement Google Sign-In (if not already done)

Install dependencies:

```bash
npm install expo-auth-session expo-web-browser expo-crypto
```

Add Google Sign-In code (example):

```javascript
import * as Google from 'expo-auth-session/providers/google';
import * as WebBrowser from 'expo-web-browser';

WebBrowser.maybeCompleteAuthSession();

export default function LoginScreen() {
  const [request, response, promptAsync] = Google.useAuthRequest({
    webClientId: '1030695005918-aaav99eu0h5mtmo6vpna0gbrtlf42m95',
  });

  useEffect(() => {
    if (response?.type === 'success') {
      const { authentication } = response;
      handleGoogleSignIn(authentication);
    }
  }, [response]);

  const handleGoogleSignIn = async (authentication) => {
    try {
      // Get user info from Google
      const userInfoResponse = await fetch(
        'https://www.googleapis.com/oauth2/v3/userinfo',
        {
          headers: { Authorization: `Bearer ${authentication.accessToken}` },
        }
      );
      const userInfo = await userInfoResponse.json();

      // Send to your backend
      const response = await fetch(
        'https://ueventtrack.online/api/auth/google/mobile',
        {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            email: userInfo.email,
            name: userInfo.name,
            googleId: userInfo.sub,
            avatar: userInfo.picture,
          }),
        }
      );

      const data = await response.json();
      
      if (data.token) {
        // Store token and navigate
        await AsyncStorage.setItem('token', data.token);
        // Navigate to main app
      }
    } catch (error) {
      console.error('Google Sign-In error:', error);
    }
  };

  return (
    <Button
      title="Sign in with Google"
      disabled={!request}
      onPress={() => promptAsync()}
    />
  );
}
```

---

## EAS Build Profiles

Add these profiles to your `eas.json`:

```json
{
  "build": {
    "development": {
      "developmentClient": true,
      "distribution": "internal"
    },
    "preview": {
      "distribution": "internal",
      "android": {
        "buildType": "apk"
      }
    },
    "production": {
      "distribution": "store",
      "android": {
        "buildType": "aab"
      }
    }
  }
}
```

---

## Testing Your Preview APK

1. **Build the APK**:
   ```bash
   eas build --profile preview --platform android
   ```

2. **Download from EAS**: 
   - EAS will give you a download link
   - Or check https://expo.dev/accounts/[your-account]/projects/[your-project]/builds

3. **Install on device**:
   - Transfer APK to device
   - Enable "Install from unknown sources"
   - Install and open

4. **Test Google Sign-In**:
   - Tap "Sign in with Google"
   - Select Google account
   - Should redirect back to app

---

## Differences: Preview vs Production APK

| Feature | Preview APK | Production APK |
|---------|------------|----------------|
| Build command | `eas build --profile preview` | `eas build --profile production` |
| Signing | EAS managed keystore | Your release keystore |
| Distribution | Internal testing | Google Play Store or direct |
| SHA-1 | From EAS keystore | From your keystore |
| File type | APK | AAB (for Play Store) |

---

## Important Notes for Preview

1. **Use Web Client ID**: For preview builds, you can use just the Web Client ID (`1030695005918-...`)
2. **EAS Keystore**: EAS automatically manages the keystore for preview builds
3. **Test Users**: Make sure your test users are added in Google Cloud Console OAuth consent screen
4. **Internal Distribution**: Preview APKs are for internal testing only

---

## Troubleshooting Preview APK

### "Sign in failed"
- Check SHA-1 is added to Google Cloud Console
- Verify package name matches `app.json`
- Make sure you're using correct Client ID

### "This app is not verified"
- Normal for testing phase
- Add your email to Test Users in OAuth consent screen
- Click "Advanced" → "Go to [App name] (unsafe)" to continue

### "Invalid client"
- Use the Web Client ID: `1030695005918-aaav99eu0h5mtmo6vpna0gbrtlf42m95`
- Don't create Android Client ID for preview (optional)

---

## Quick Commands Reference

```bash
# Build preview APK
eas build --profile preview --platform android

# Check build status
eas build:list

# Get credentials info
eas credentials

# View build details
eas build:view [build-id]

# Install on device via QR code
# EAS provides this after build completes
```

---

## What You Need Right Now

For a quick preview APK to test:

1. ✅ **Web Client ID**: Already have (`1030695005918-...`)
2. ✅ **Backend endpoint**: Already working (`ueventtrack.online`)
3. ⚠️ **SHA-1 in Google Cloud**: Need to add from EAS
4. ⚠️ **Package name**: Set in `app.json`
5. ⚠️ **Google Sign-In code**: Check if implemented in mobile app

---

## Next Steps

1. Run `eas build --profile preview --platform android`
2. Get SHA-1 from EAS credentials
3. Add SHA-1 to Google Cloud Console
4. Download and test APK
5. If it works, proceed to production build!

