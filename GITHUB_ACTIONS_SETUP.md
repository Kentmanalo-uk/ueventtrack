# GitHub Actions Setup - Build APK Automatically

## ✅ Workflow Created and Pushed!

The GitHub Actions workflow is now live at:
`https://github.com/Kentmanalo-uk/ueventtrack/actions`

---

## 🔑 Step 1: Add EXPO_TOKEN Secret (REQUIRED)

The workflow needs your Expo access token to build the app.

### Get Your Expo Token:
```bash
cd d:\Ueventtrack\Ueventtrack_2\USG_app
eas whoami
# If logged in, run:
eas build:configure
# When prompted, generate a token or use:
npx expo login
```

Or get it from: https://expo.dev/accounts/emnl1215s-team/settings/access-tokens

### Add Token to GitHub:

1. Go to: `https://github.com/Kentmanalo-uk/ueventtrack/settings/secrets/actions`

2. Click **"New repository secret"**

3. **Name**: `EXPO_TOKEN`

4. **Secret**: Paste your Expo access token

5. Click **"Add secret"**

---

## 🚀 Step 2: Trigger the Build

### Option A: Manual Trigger (Recommended)
1. Go to: `https://github.com/Kentmanalo-uk/ueventtrack/actions`
2. Click **"Build Android APK"** workflow (left sidebar)
3. Click **"Run workflow"** button (right side)
4. Select **"main"** branch
5. Click **"Run workflow"**

### Option B: Automatic (on push)
The workflow will automatically run whenever you push to main branch.

---

## ⏱️ Step 3: Monitor Build Progress

1. Go to: `https://github.com/Kentmanalo-uk/ueventtrack/actions`
2. Click on the running workflow
3. Watch the build progress (takes ~5-10 minutes for GitHub Actions + 20-30 minutes for EAS Build)

---

## 📱 Step 4: Get the APK

Once the build completes:

1. Go to: `https://expo.dev/accounts/emnl1215s-team/projects/uevent/builds`
2. Find the latest build (will show "Finished")
3. Copy the **"Application Archive URL"**
4. Example: `https://expo.dev/artifacts/eas/[NEW_ARTIFACT_ID].apk`

---

## 🔄 Step 5: Update Frontend Links

Replace APK URLs in `frontend/src/pages/HomePage.jsx`:

```javascript
// Line ~112 (Navbar button)
href="https://expo.dev/artifacts/eas/[NEW_ARTIFACT_ID].apk"

// Line ~408 (Hero section button)
href="https://expo.dev/artifacts/eas/[NEW_ARTIFACT_ID].apk"
```

Then rebuild frontend:
```bash
cd d:\Ueventtrack\Ueventtrack_2\frontend
npm run build
# Deploy dist/ folder
```

---

## ✅ Expected Result

After build completes:
- ✅ New APK **WITHOUT Google Sign-In button**
- ✅ Email/password authentication only
- ✅ All features working (barcode, face recognition)
- ✅ Version 2.0.0
- ✅ Latest commit (9aea3e8)

---

## 🆘 Troubleshooting

### If Build Fails:
1. Check you added EXPO_TOKEN secret correctly
2. Verify token is not expired
3. Check workflow logs for errors

### If Token Doesn't Work:
Generate a new token:
```bash
cd d:\Ueventtrack\Ueventtrack_2\USG_app
eas login
# Then create token at: https://expo.dev/accounts/emnl1215s-team/settings/access-tokens
```

---

## 📋 Quick Checklist

- [ ] Add EXPO_TOKEN to GitHub secrets
- [ ] Trigger workflow manually from GitHub Actions
- [ ] Wait for build to complete (~30 mins)
- [ ] Get APK download link from Expo dashboard
- [ ] Update frontend links with new APK URL
- [ ] Rebuild and deploy frontend

---

## 🎯 IMMEDIATE NEXT STEPS

1. **NOW**: Go to https://expo.dev/accounts/emnl1215s-team/settings/access-tokens
2. **Create** an access token (or copy existing one)
3. **Add** to GitHub: https://github.com/Kentmanalo-uk/ueventtrack/settings/secrets/actions
4. **Trigger** build: https://github.com/Kentmanalo-uk/ueventtrack/actions

---

**Status**: ✅ Workflow ready, waiting for EXPO_TOKEN
**Repository**: https://github.com/Kentmanalo-uk/ueventtrack
**Actions**: https://github.com/Kentmanalo-uk/ueventtrack/actions
