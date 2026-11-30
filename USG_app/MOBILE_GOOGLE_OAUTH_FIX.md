# Mobile App Google OAuth Fix

## Problem
The app is crashing with `ExpoCrypto` native module not found error because we added Google OAuth which requires native modules.

## ✅ Solution Installed
I've already installed the required dependencies:
- `expo-crypto` (SDK 58.0.9)
- `expo-random` (14.0.1)

## 🔧 What You Need To Do

Since you're using `expo-dev-client`, native modules require a rebuild of the development client.

### Option 1: Rebuild Development Client (Recommended)

**For Android:**
```bash
cd USG_app
npx expo run:android
```

This will:
1. Build a new development client with the native modules
2. Install it on your device/emulator
3. Start the development server

**For iOS:**
```bash
cd USG_app
npx expo run:ios
```

### Option 2: Use EAS Build (For Testing/Production)

```bash
cd USG_app

# Build for Android
eas build --profile development --platform android

# Build for iOS
eas build --profile development --platform ios
```

### Option 3: Temporary Fix - Disable Google OAuth on Mobile

If you need the app working immediately without rebuilding, I can temporarily disable Google OAuth on mobile until you rebuild:

**Let me know if you want Option 3**, and I'll comment out the Google OAuth code so your app works again.

## 🚀 After Rebuild

Once you rebuild with the new native modules:

1. **Clear app data** (Settings > Apps > UEvent > Clear Data)
2. **Restart Metro bundler**: Stop and run `npm start` again
3. **Test Google Sign-In**:
   - Tap "Sign in with Google"
   - Should open Google sign-in flow
   - After signing in, should return to app with user data

## 📱 What Changed

**Before:**
- Used `@react-native-google-signin/google-signin` (didn't work)

**After:**
- Using `expo-auth-session` with `expo-crypto`
- More reliable and Expo-native solution
- Works on both Android and iOS
- No complex native setup needed

## 🔍 Troubleshooting

### If you still get the error after rebuilding:

1. **Clear Metro bundler cache:**
   ```bash
   npx expo start --clear
   ```

2. **Reinstall node_modules:**
   ```bash
   rm -rf node_modules
   npm install
   ```

3. **Clear Expo cache:**
   ```bash
   npx expo start --clear
   ```

4. **Rebuild again:**
   ```bash
   npx expo run:android
   ```

### If Google Sign-In doesn't work:

1. Check the console logs for the redirect URI
2. Add that URI to Google Cloud Console
3. Make sure Android OAuth client is configured correctly

## 📝 Current Configuration

**Mobile app uses:**
- **Web Client ID**: `1030695005918-aaav99eu0h5mtmo6vpna0gbrtlf42m95.apps.googleusercontent.com`
- **Expo Proxy**: Enabled (useProxy: true)
- **Redirect URI**: Automatically handled by Expo

**Backend endpoint:**
- `POST https://ueventtrack.online/api/auth/google/mobile`
- Creates student accounts
- Returns auth token

## 🎯 Quick Start Command

**Run this to rebuild and start:**
```bash
cd USG_app
npx expo run:android
```

The app will automatically rebuild with the new native modules and launch on your device.

---

**Need the app working immediately?** Let me know and I'll temporarily disable Google OAuth until you can rebuild!
