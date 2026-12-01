# Current APK Status - U-EventTrack v2.0.0

## ⚠️ IMPORTANT: Google Sign-In Status

### Current Situation
The **code has Google Sign-In removed** (commit `e8ec01e`), but we're experiencing technical issues building a new APK due to git repository cloning errors during the EAS build process.

---

## 📱 Available APK Downloads

### Latest Working Build
**Build ID**: `c6c07a5a-e44e-4759-ab65-e11f095e0c7d`
- **Download**: `https://expo.dev/artifacts/eas/RyO8eSxwdciGF9XTx7Tg2y83ppKjOYl8IwjC2khA4sM.apk`
- **Status**: ⚠️ **Still has Google Sign-In button**
- **Commit**: `0f55575` (before removal)
- **Built**: December 1, 2026, 8:13 AM - 8:22 AM
- **Version**: 2.0.0
- **SDK**: 58.0.0

### Alternative Build
**Build ID**: `61a2ebb7-769f-40e2-8431-ccca11b74e7b`
- **Download**: `https://expo.dev/artifacts/eas/V2wCvj_1KRn4R1M6eyUIoyDCwAb06dpCfPPYSY-cJ8c.apk`
- **Status**: ⚠️ **Still has Google Sign-In button**
- **Commit**: `376556e` (before removal)
- **Built**: December 1, 2026, 1:40 AM
- **Version**: 2.0.0

---

## ✅ Code Status (What's Ready)

### Latest Commit: `e8ec01e`
✅ **Google Sign-In REMOVED from code**
- `USG_app/App.jsx`: 107 lines of Google OAuth code removed
- `USG_app/package.json`: Google packages removed
- `frontend/`: Google Sign-In button removed
- `backend/routes/api.php`: Google routes commented

### What's Working in Code
✅ Email/password authentication only
✅ All features intact (barcode, face recognition, mobile check-in)
✅ No external OAuth dependencies
✅ Cleaner authentication flow

---

## 🚧 Build Issue

### Error Encountered
```
Error: git clone --no-checkout --no-hardlinks --depth 1 
file:///D:/Ueventtrack/Ueventtrack_2 [temp] 
exited with non-zero code: 128
```

### Root Cause
EAS Build is unable to clone the git repository during the build process, possibly due to:
1. Git LFS objects
2. Submodules
3. File system permissions
4. Repository size/structure

---

## 🔧 Recommended Solutions

### Option 1: Manual GitHub Actions Build (Recommended)
Create `.github/workflows/build-apk.yml`:
```yaml
name: Build APK
on:
  workflow_dispatch:
jobs:
  build:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v3
      - uses: actions/setup-node@v3
      - name: Setup EAS
        uses: expo/expo-github-action@v8
        with:
          eas-version: latest
          token: ${{ secrets.EXPO_TOKEN }}
      - name: Build APK
        run: |
          cd USG_app
          eas build --platform android --profile preview --non-interactive
```

### Option 2: Use Expo Web Dashboard
1. Go to https://expo.dev/accounts/emnl1215s-team/projects/uevent
2. Click "Build" → "Android" → "Create Build"
3. Select "preview" profile
4. Wait for build to complete (~20-30 minutes)

### Option 3: Build on Linux/Mac Machine
```bash
# Clone repo on Linux/Mac
git clone https://github.com/Kentmanalo-uk/ueventtrack.git
cd ueventtrack/USG_app
npm install
eas build --platform android --profile preview
```

### Option 4: Use the Existing APK (Temporary)
Since users can still use email/password authentication (Google Sign-In just shows a button that doesn't work in the current APK), you can:
1. Deploy frontend with current APK links
2. Document that Google Sign-In button doesn't work
3. Build new APK later when issue is resolved

---

## 📋 Summary Table

| Component | Google Sign-In Status | Version | Status |
|-----------|----------------------|---------|--------|
| **Source Code** | ❌ Removed | Latest (e8ec01e) | ✅ Ready |
| **Latest APK** | ⚠️ Still has button | 2.0.0 (c6c07a5a) | ⚠️ Outdated |
| **Frontend** | ❌ Removed | Updated | ✅ Ready |
| **Backend** | ❌ Routes commented | Updated | ✅ Ready |

---

## 🎯 Immediate Action Plan

### For Production Deployment Now:
1. Use latest available APK: `https://expo.dev/artifacts/eas/RyO8eSxwdciGF9XTx7Tg2y83ppKjOYl8IwjC2khA4sM.apk`
2. Document: "Google Sign-In button visible but non-functional - use email/password"
3. Deploy frontend and backend (both have Google removed)
4. Plan to rebuild APK using Option 1 or 2 above

### For Clean Build (Preferred):
1. Set up GitHub Actions workflow (Option 1)
2. Run manual workflow dispatch
3. Download new APK artifact
4. Update frontend links
5. Redeploy

---

## 📞 Support & Next Steps

**Current Working Downloads**:
- APK (with Google button): `https://expo.dev/artifacts/eas/RyO8eSxwdciGF9XTx7Tg2y83ppKjOYl8IwjC2khA4sM.apk`

**Recommended**: Use Expo Dashboard (Option 2) to trigger a new build from the web interface, which may bypass the local git clone issues.

---

**Last Updated**: December 1, 2026
**Code Status**: ✅ Ready (Google removed)
**APK Status**: ⚠️ Needs rebuild
**Frontend Status**: ✅ Ready (Google removed)
**Backend Status**: ✅ Ready (Google compatible)
