# Google Sign-In Flow - U-EventTrack APK

## 🔄 How Google Sign-In Works in Your APK

```
┌─────────────────────────────────────────────────────────────────┐
│                        STUDENT'S DEVICE                          │
│                                                                   │
│  1. Opens U-EventTrack APK                                       │
│  2. Taps "Sign in with Google" button                           │
│     ↓                                                             │
│  3. Opens Google Account Picker                                  │
│     (Shows all Google accounts on device)                        │
│     ↓                                                             │
│  4. Selects Google account                                       │
│     ↓                                                             │
│  5. Google authenticates user                                    │
│     ↓                                                             │
│  6. Returns: accessToken + idToken                               │
└──────────────────────────┬──────────────────────────────────────┘
                           │
                           ↓
┌─────────────────────────────────────────────────────────────────┐
│                     EXPO AUTH SESSION                            │
│                                                                   │
│  7. Fetches user info from Google:                               │
│     - Email (e.g., student@gmail.com)                           │
│     - Name (e.g., Juan Dela Cruz)                               │
│     - Google ID (e.g., 1234567890)                              │
│     - Avatar (profile picture URL)                               │
└──────────────────────────┬──────────────────────────────────────┘
                           │
                           ↓
┌─────────────────────────────────────────────────────────────────┐
│                   YOUR LARAVEL BACKEND                           │
│               (ueventtrack.online/api)                           │
│                                                                   │
│  8. POST /auth/google/mobile                                     │
│     Body: { email, name, googleId, avatar }                     │
│     ↓                                                             │
│  9. Check if user exists in database                             │
│     ↓                                                             │
│     ┌─────────────────────────────────────┐                     │
│     │ User exists?                         │                     │
│     │  ✅ YES → Update google_id          │                     │
│     │  ❌ NO  → Create new User record    │                     │
│     │          with role = 'student'       │                     │
│     └─────────────────────────────────────┘                     │
│     ↓                                                             │
│  10. Generate Sanctum authentication token                       │
│      ↓                                                            │
│  11. Return: { token, user }                                     │
└──────────────────────────┬──────────────────────────────────────┘
                           │
                           ↓
┌─────────────────────────────────────────────────────────────────┐
│                     BACK TO APK                                  │
│                                                                   │
│  12. Store token in AsyncStorage                                 │
│  13. Set user state                                              │
│  14. Navigate to Student Dashboard                               │
│      ↓                                                            │
│  15. ✅ STUDENT IS NOW SIGNED IN                                │
└─────────────────────────────────────────────────────────────────┘
```

---

## 🔐 Security Flow

```
┌───────────────────┐      ┌──────────────────┐      ┌─────────────────┐
│   Student APK     │      │  Google OAuth    │      │ Your Backend    │
│   (Any Device)    │      │                  │      │  (Laravel API)  │
└─────────┬─────────┘      └────────┬─────────┘      └────────┬────────┘
          │                         │                         │
          │  1. Sign in with Google │                         │
          ├────────────────────────>│                         │
          │                         │                         │
          │  2. User selects account│                         │
          │     + authenticates     │                         │
          │                         │                         │
          │  3. Access Token        │                         │
          │     + ID Token          │                         │
          │<────────────────────────┤                         │
          │                         │                         │
          │  4. POST /auth/google/mobile                     │
          │     { email, name,      │                         │
          │       googleId }        │                         │
          ├─────────────────────────┴────────────────────────>│
          │                                                    │
          │  5. ✅ Token verified                             │
          │     🔍 Check user in DB                           │
          │     ➕ Create if new                              │
          │                                                    │
          │  6. Sanctum Token { token, user }                 │
          │<───────────────────────────────────────────────────┤
          │                                                    │
          │  7. Store token                                   │
          │     ✅ Authenticated                              │
          │                                                    │
          │  8. All future requests                           │
          │     include Bearer token                          │
          ├───────────────────────────────────────────────────>│
          │                                                    │
```

---

## 📦 What Gets Stored in Database

When a student signs in with Google, your backend creates:

**Table: `users`**

| Field              | Example Value                          |
|--------------------|----------------------------------------|
| id                 | 123                                    |
| name               | Juan Dela Cruz                         |
| email              | juan.delacruz@gmail.com                |
| google_id          | 1234567890 (Google's user ID)          |
| avatar             | https://lh3.googleusercontent.com/... |
| password           | (random hash - not used for OAuth)     |
| role               | student                                |
| email_verified_at  | 2025-01-15 10:30:00                    |
| created_at         | 2025-01-15 10:30:00                    |

---

## 🎯 Why This Works for All Students

### ✅ No Device Registration Needed
- Each student uses **their own Google account**
- Google OAuth is tied to the **APK's signing certificate** (SHA-1)
- As long as the APK is signed with the same certificate, it works

### ✅ No Play Store Required
- You can distribute the APK directly (e.g., Google Drive, Telegram)
- Students install using "Install from Unknown Sources"
- Google OAuth still works because:
  1. Package name matches: `com.emnl2004.USG_app`
  2. SHA-1 fingerprint matches the one in Google Cloud Console

### ✅ Backend Creates Accounts Automatically
- First-time sign-in → New user record created
- Subsequent sign-ins → Existing user logged in
- Each student gets their own account

---

## 🔧 Technical Details

### OAuth Client IDs You Need

| Client Type | Purpose                        | Required |
|------------|--------------------------------|----------|
| **Web**    | Used by expo-auth-session      | ✅ Yes   |
|            | Client ID: 1030695005918-...   |          |
| **Android**| Links SHA-1 to your package    | ✅ Yes   |
|            | Package: com.emnl2004.USG_app  |          |

### Why You Need Both:

1. **Web Client ID**
   - Used in `App.jsx` for `AuthSession.useAuthRequest()`
   - Expo's auth proxy uses this to communicate with Google

2. **Android Client ID**
   - Tells Google: "APKs signed with this SHA-1 are authorized"
   - Allows your APK to use Google Sign-In

---

## 🐛 Common Issues

### Issue: "Sign in failed" or "12501 error"

**Cause**: SHA-1 fingerprint mismatch

**Solution**:
1. Get SHA-1 from EAS: `eas credentials`
2. Add it to Google Cloud Console → Android OAuth Client
3. Rebuild APK: `eas build --platform android --profile preview`

---

### Issue: "Only institutional emails allowed"

**Cause**: Backend restricts email domains

**Solution**:
- Add more domains in `GoogleAuthController.php`:
  ```php
  if (in_array($emailDomain, ['mindoro.edu.ph', 'minsu.edu.ph', 'gmail.com'])) {
  ```
- Or remove `gmail.com` to restrict to institutional emails only

---

### Issue: APK works on one device but not another

**Cause**: Device-specific Google Play Services issue

**Solution**:
1. Update Google Play Services on the device
2. Clear Google Play Services cache:
   - Settings → Apps → Google Play Services → Storage → Clear Cache
3. Reinstall the APK

---

## 📱 Distribution Checklist

Before sharing your APK with students:

```
[ ] ✅ SHA-1 fingerprint added to Google Cloud Console
[ ] ✅ Android OAuth Client ID created
[ ] ✅ Web Client ID working
[ ] ✅ APK rebuilt after Google Cloud changes
[ ] ✅ Tested on 2+ devices with different Google accounts
[ ] ✅ Backend creates student records correctly
[ ] ✅ Students can check in to events after sign-in
```

---

## 🎓 For Students

**Installation Instructions** (share with students):

1. Download `U-EventTrack.apk`
2. Enable "Install from Unknown Sources" in Settings
3. Install the APK
4. Open the app
5. Tap "Sign in with Google"
6. Select your Google account
7. Grant permissions
8. ✅ You're in!

---

## 📊 Expected User Experience

| Step | What Student Sees                         | Duration |
|------|-------------------------------------------|----------|
| 1    | Opens app → "Sign in with Google" button  | 1 sec    |
| 2    | Taps button → Google account picker       | 1 sec    |
| 3    | Selects account → "Allow U-EventTrack?"   | 2 sec    |
| 4    | Taps "Allow" → Loading indicator          | 2 sec    |
| 5    | ✅ Redirected to Student Dashboard        | 1 sec    |
| **Total** | **~7 seconds**                       | **7 sec** |

---

**Last Updated**: January 2025
