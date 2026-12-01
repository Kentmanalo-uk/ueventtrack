# Google Sign-In Setup for U-EventTrack APK

## Current Configuration

- **Package Name**: `com.emnl2004.USG_app`
- **Web Client ID**: `1030695005918-aaav99eu0h5mtmo6vpna0gbrtlf42m95.apps.googleusercontent.com`
- **Backend API**: `https://ueventtrack.online/api/auth/google/mobile`

## ✅ What You Already Have

1. ✅ Google Sign-In packages installed (`@react-native-google-signin/google-signin`, `expo-auth-session`)
2. ✅ Backend Laravel API configured for Google OAuth
3. ✅ Web Client ID configured in App.jsx
4. ✅ EAS Build configuration ready

---

## 🔧 Setup Steps for APK Distribution

### Step 1: Get Your Android SHA-1 Fingerprint

Since you're using EAS Build for your preview APK, you need the **signing certificate SHA-1**.

Run this command:

```bash
cd d:\Ueventtrack\Ueventtrack_2\USG_app
eas credentials
```

Then:
1. Select **Android**
2. Select **production** or **preview** (whichever profile you use to build)
3. Choose **Keystore: Manage everything needed to build your project**
4. Copy the **SHA-1 fingerprint**

**Example output:**
```
SHA-1 Fingerprint: AA:BB:CC:DD:11:22:33:44:55:66:77:88:99:AA:BB:CC:DD:EE:FF:00
```

---

### Step 2: Configure Google Cloud Console

Go to [Google Cloud Console](https://console.cloud.google.com/)

#### 2.1 Create Android OAuth Client ID

1. Go to **APIs & Services** → **Credentials**
2. Click **+ CREATE CREDENTIALS** → **OAuth client ID**
3. Select **Application type**: **Android**
4. Fill in:
   - **Name**: `U-EventTrack Android`
   - **Package name**: `com.emnl2004.USG_app`
   - **SHA-1 certificate fingerprint**: (paste the SHA-1 from Step 1)
5. Click **CREATE**

#### 2.2 Verify Your Web Client ID

Confirm you have a **Web application** OAuth client ID:
- **Client ID**: `1030695005918-aaav99eu0h5mtmo6vpna0gbrtlf42m95.apps.googleusercontent.com`

If you need to add redirect URIs:
- Go to your **Web client ID** settings
- Under **Authorized redirect URIs**, add:
  ```
  https://auth.expo.io/@emnl1215s-team/uevent
  ```

---

### Step 3: Update app.json (If Needed)

Your `app.json` already has the correct package name. Verify:

```json
{
  "expo": {
    "android": {
      "package": "com.emnl2004.USG_app"
    }
  }
}
```

✅ This is correct - no changes needed.

---

### Step 4: Rebuild Your APK

After configuring Google Cloud Console, rebuild your APK:

```bash
cd d:\Ueventtrack\Ueventtrack_2\USG_app
eas build --platform android --profile preview
```

Wait for the build to complete (this may take 10-15 minutes).

---

### Step 5: Download and Test

1. Download the new APK from the EAS Build page
2. Install it on your test device
3. Try signing in with Google using **any Gmail account**
4. Verify that:
   - ✅ Google Sign-In popup appears
   - ✅ You can select a Google account
   - ✅ The app receives the user data
   - ✅ You're redirected to the student dashboard

---

## 📱 Testing with Multiple Students

After completing the setup:

1. **Share the APK** with your students (via Google Drive, Telegram, etc.)
2. **Each student** can install the APK on their Android device
3. **Each student** can sign in using their own Google account
4. The backend will create a student account automatically for new users

---

## ⚠️ Important Notes

### Allowed Email Domains

Your backend currently allows these domains:
- `@mindoro.edu.ph`
- `@minsu.edu.ph`
- `@gmail.com` ✅

If you want to **restrict to institutional emails only**, edit:

**File**: `backend/app/Http/Controllers/GoogleAuthController.php`

Change line ~247:
```php
if (in_array($emailDomain, ['mindoro.edu.ph', 'minsu.edu.ph'])) {
    // Remove 'gmail.com' to restrict
```

### Student vs Officer Accounts

- **Mobile App** (`/auth/google/mobile`): Creates **student** accounts
- **Web Dashboard** (`/auth/google`): Creates **officer** accounts

Students who sign in via mobile get `role = 'student'` automatically.

---

## 🐛 Troubleshooting

### Error: "Sign in failed" or "OAuth error"

**Solution**: 
1. Verify SHA-1 fingerprint is correctly registered in Google Cloud Console
2. Ensure you created an **Android** OAuth client ID (not just Web)
3. Rebuild the APK after any Google Cloud Console changes

### Error: "Only institutional emails allowed"

**Solution**:
- If you want to allow any Gmail account, verify `gmail.com` is in the allowed domains list
- Or provide institutional email addresses to your students

### Students can't see the app after installation

**Solution**:
- Enable **Install from Unknown Sources** in Android settings
- Or use ADB to install: `adb install path/to/app.apk`

---

## 📋 Checklist

Before distributing your APK to students:

- [ ] Get SHA-1 fingerprint from EAS credentials
- [ ] Create Android OAuth Client ID in Google Cloud Console
- [ ] Add SHA-1 to the Android OAuth client
- [ ] Verify Web Client ID and redirect URIs
- [ ] Rebuild APK using `eas build`
- [ ] Test on at least 2 different devices with different Google accounts
- [ ] Verify backend creates student accounts correctly
- [ ] Share APK with students

---

## 🎉 Success Criteria

Your setup is complete when:

✅ Any student can download and install your APK
✅ Students can tap "Sign in with Google"
✅ Google authentication popup appears
✅ Students can select their Google account
✅ App redirects to Student Dashboard after successful sign-in
✅ Backend creates a new student record in the database
✅ Students can check in to events using the app

---

## 🔗 Useful Links

- [Google Cloud Console](https://console.cloud.google.com/)
- [EAS Build Dashboard](https://expo.dev/accounts/emnl1215s-team/projects/uevent/builds)
- [Expo Auth Session Docs](https://docs.expo.dev/versions/latest/sdk/auth-session/)

---

## Need Help?

If you encounter issues, check:
1. Browser console / React Native logs for error messages
2. Laravel logs: `backend/storage/logs/laravel.log`
3. Google Cloud Console → **APIs & Services** → **OAuth consent screen** status

---

**Last Updated**: January 2025
**App Version**: 2.0.0
