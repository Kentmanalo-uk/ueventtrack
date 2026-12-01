# ✅ Google Sign-In Quick Start

You're almost ready! Your U-EventTrack APK already has Google Sign-In configured. You just need to complete the Google Cloud setup.

---

## 🚀 Quick Start (3 Steps)

### Step 1: Get SHA-1 Fingerprint

```bash
cd d:\Ueventtrack\Ueventtrack_2\USG_app
eas credentials
```

Select: **Android** → **preview** → **Keystore** → Copy the **SHA-1 fingerprint**

---

### Step 2: Add to Google Cloud Console

1. Go to [Google Cloud Console](https://console.cloud.google.com/apis/credentials)
2. Click **+ CREATE CREDENTIALS** → **OAuth client ID**
3. Select **Android**
4. Fill in:
   - **Name**: `U-EventTrack Android`
   - **Package name**: `com.emnl2004.USG_app`
   - **SHA-1**: (paste from Step 1)
5. Click **CREATE**

---

### Step 3: Rebuild APK

```bash
eas build --platform android --profile preview
```

Wait 10-15 minutes, then download the APK and share with students!

---

## 🎉 That's It!

Each student can now:
1. Install your APK
2. Sign in with **their own Google account**
3. Access their student dashboard
4. Check in to events

No Firebase needed. No per-device configuration needed.

---

## 📚 More Info

- **Detailed Setup**: See [GOOGLE_SIGNIN_SETUP.md](./GOOGLE_SIGNIN_SETUP.md)
- **Technical Flow**: See [GOOGLE_SIGNIN_FLOW.md](./GOOGLE_SIGNIN_FLOW.md)
- **Automated Script**: Run `.\setup-google-signin.ps1`

---

## ⚠️ Important

**Current Web Client ID** (already in your code):
```
1030695005918-aaav99eu0h5mtmo6vpna0gbrtlf42m95.apps.googleusercontent.com
```

✅ No code changes needed - this is already configured in `App.jsx`

---

## 🐛 Troubleshooting

**"Sign in failed"**
→ Check SHA-1 is added to Google Cloud Console

**"Only institutional emails allowed"**
→ Your backend accepts: `@mindoro.edu.ph`, `@minsu.edu.ph`, `@gmail.com`

**APK not installing**
→ Enable "Install from Unknown Sources" in Android settings

---

## 📞 Need Help?

Check the logs:
- **APK**: React Native Debugger
- **Backend**: `backend/storage/logs/laravel.log`

---

**Package Name**: `com.emnl2004.USG_app`  
**Current Version**: 2.0.0  
**Last Updated**: January 2025
