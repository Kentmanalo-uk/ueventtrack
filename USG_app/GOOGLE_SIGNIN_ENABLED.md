# Google Sign-In Enabled in Mobile App ✅

## Changes Made

### 1. Enabled Google OAuth
- Changed `GOOGLE_OAUTH_ENABLED` from `false` to `true`
- Uncommented WebBrowser initialization
- Uncommented Google OAuth imports

### 2. Uncommented Google OAuth Configuration
- `AuthSession.useAutoDiscovery` for Google accounts
- Redirect URI configuration with Expo proxy
- OAuth request hook with client ID: `1030695005918-aaav99eu0h5mtmo6vpna0gbrtlf42m95`
- Scopes: `openid`, `profile`, `email`

### 3. Enabled Google Sign-In Handler
- Uncommented `handleGoogleSignInSuccess` function
- Fetches user info from Google API
- Sends authentication to backend at `/auth/google/mobile`
- Stores token and user data in AsyncStorage
- Sets axios authorization header

### 4. Google Sign-In Button
- Already present in the UI (controlled by `GOOGLE_OAUTH_ENABLED`)
- Shows on landing page
- Disabled state while loading or request not ready

## What's Included

✅ Google OAuth configuration
✅ Authentication flow
✅ Token storage
✅ User data management
✅ Error handling
✅ Loading states
✅ UI button

## Dependencies Required

All dependencies are already installed:
- `expo-auth-session` ✅
- `expo-web-browser` ✅
- `expo-crypto` ✅

## Next Steps to Build APK

### 1. Commit Changes
```bash
git add USG_app/App.jsx
git commit -m "Enable Google Sign-In for APK build"
```

### 2. Build Preview APK
```bash
cd USG_app
eas build --profile preview --platform android
```

### 3. Get SHA-1 After Build
```bash
eas credentials
```
Select: Android → Keystore → View

### 4. Add SHA-1 to Google Cloud Console
1. Go to https://console.cloud.google.com/
2. Navigate to APIs & Services → Credentials
3. Find your OAuth 2.0 Client ID
4. Add the SHA-1 fingerprint from EAS
5. Add package name from your app.json
6. Save

### 5. Test the APK
- Download APK from EAS
- Install on Android device
- Tap "Sign in with Google"
- Select Google account
- Should authenticate and redirect back to app

## Configuration Details

### Client ID
- **Web Client ID**: `1030695005918-aaav99eu0h5mtmo6vpna0gbrtlf42m95`
- **Backend**: `https://ueventtrack.online/api`
- **Endpoint**: `/auth/google/mobile`

### Redirect URI
- Uses Expo's auth proxy
- Automatically handled by `AuthSession.makeRedirectUri({ useProxy: true })`
- No manual configuration needed

## Testing Checklist

Before releasing:
- [ ] Build APK successfully
- [ ] Get SHA-1 from EAS credentials
- [ ] Add SHA-1 to Google Cloud Console
- [ ] Install APK on physical device
- [ ] Test Google Sign-In flow
- [ ] Verify token is stored
- [ ] Verify user can access dashboard
- [ ] Test logout and re-login

## Troubleshooting

### "Sign in failed"
- Check SHA-1 is added to Google Cloud Console
- Verify package name matches app.json
- Check internet connection

### "Invalid client"
- Verify using correct Client ID
- Check OAuth consent screen is configured

### "This app is not verified"
- Normal for testing
- Add test users in OAuth consent screen
- Or click "Advanced" → "Go to [App] (unsafe)"

## Notes

- Google Sign-In only works in built APK, not in Expo Go
- Expo Go uses different signing keys
- Must add EAS build SHA-1 to Google Cloud Console
- Students can register with Google email
- Backend creates student account automatically

