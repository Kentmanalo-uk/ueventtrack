# Latest APK Build Information

## Build Details
- **Build ID:** 61a2ebb7-769f-40e2-8431-ccca11b74e7b
- **Platform:** Android
- **Status:** ✅ Finished Successfully
- **Profile:** preview
- **SDK Version:** 58.0.0
- **App Version:** 2.0.0
- **Commit:** 376556e0cf2bf40ca7dcf65c396fdc26cf012a1c
- **Built At:** November 30, 2026, 10:36:19 PM
- **Built By:** emnl1215

## Download Link
**APK URL:** https://expo.dev/artifacts/eas/V2wCvj_1KRn4R1M6eyUIoyDCwAb06dpCfPPYSY-cJ8c.apk

## What's Included in This Build

### ✅ Google Sign-In Enabled
- Full Google OAuth integration
- @react-native-google-signin/google-signin package installed
- Google Sign-In button active in mobile app
- WebBrowser and AuthSession modules configured

### ✅ Bug Fixes
- Fixed duplicate `handleGoogleSignIn` function syntax error
- Updated `expo-image-picker` to latest version (fixed compilation error)
- Event status calculation working correctly

### ✅ Features
- Face enrollment and recognition
- Barcode/QR code scanning for check-in
- Event management and attendance tracking
- Real-time event status updates
- Student profile and fines system
- Settings and preferences

## Google OAuth Configuration Required

### For APK Testing (Preview Build)
1. Get SHA-1 fingerprint from EAS:
   ```bash
   cd USG_app
   eas credentials
   # Select: Android → Keystore → View
   ```

2. Add SHA-1 to Google Cloud Console:
   - Go to https://console.cloud.google.com
   - Navigate to: APIs & Services → Credentials
   - Edit your OAuth 2.0 Client ID
   - Under "SHA-1 certificate fingerprints", click "Add fingerprint"
   - Paste the SHA-1 from EAS
   - Save

3. Update `webClientId` in `USG_app/App.jsx` if needed:
   ```javascript
   const webClientId = 'YOUR_WEB_CLIENT_ID.apps.googleusercontent.com';
   ```

### Testing the APK
1. Download the APK from the link above
2. Install on Android device (enable "Install from unknown sources")
3. Test Google Sign-In button
4. Verify email login still works

## Landing Page Updated
Both download links on the web landing page now point to this latest build:
- Hero section "Download App" button
- App showcase "Download Mobile App" button

## Build Logs
View detailed build logs: https://expo.dev/accounts/emnl1215s-team/projects/uevent/builds/61a2ebb7-769f-40e2-8431-ccca11b74e7b

## Next Steps
1. Test the APK with Google Sign-In
2. If issues occur, check Google Cloud Console OAuth configuration
3. Ensure SHA-1 fingerprint is added correctly
4. For production build, update `eas.json` and run: `eas build --profile production --platform android`

## Previous Builds
- **fcee9f5b** (Nov 27): https://expo.dev/artifacts/eas/LiIoOl9NRUujMPUkGXfZDjH0059Hw-Otypgfr6gVwt0.apk
- **a7c8283b** (Nov 26): https://expo.dev/artifacts/eas/cZ50WFuA5j9OzqQK9bd2jP6CPPaobKToNrDz4YyWPdM.apk
- **9637e0e1** (Nov 25): https://expo.dev/artifacts/eas/kMyshkOOeBFJKuaB6kAALr0y4sEs1EVyWdCm70vsoHY.apk

---
**Documentation Updated:** November 30, 2026
