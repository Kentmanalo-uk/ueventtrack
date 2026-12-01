# Fix for EAS Build Issue - Build APK without Google Sign-In

## Problem
Local EAS builds are failing with git clone error 128. This prevents building directly from your machine.

## ✅ SOLUTION: Build from Expo Dashboard (Web)

This bypasses the local git issue by using GitHub directly.

### Step-by-Step Instructions:

#### 1. Open Expo Dashboard
Go to: https://expo.dev/accounts/emnl1215s-team/projects/uevent/builds

#### 2. Start New Build
- Click **"Build"** button (top right)
- Or click **"Create a build"**

#### 3. Configure Build
- **Platform**: Select "Android"
- **Profile**: Select "preview"
- **Git branch**: Select "main" (this will use your latest code with Google Sign-In removed)
- Click **"Build"**

#### 4. Wait for Build (20-30 minutes)
- Monitor progress in the dashboard
- Build will show status: Queued → In Progress → Finished

#### 5. Download APK
Once finished, you'll see:
- **Build ID**: (new ID will be generated)
- **Download link**: `https://expo.dev/artifacts/eas/[ARTIFACT_ID].apk`

#### 6. Update Frontend Links
Replace APK URLs in `frontend/src/pages/HomePage.jsx`:
```javascript
// Navbar button (around line 112)
href="https://expo.dev/artifacts/eas/[NEW_ARTIFACT_ID].apk"

// Hero section button (around line 408)
href="https://expo.dev/artifacts/eas/[NEW_ARTIFACT_ID].apk"
```

#### 7. Rebuild Frontend & Deploy
```bash
cd d:\Ueventtrack\Ueventtrack_2\frontend
npm run build
# Deploy dist/ folder
```

---

## Alternative: Use GitHub Actions (Automated)

Create `.github/workflows/build-android.yml`:

```yaml
name: Build Android APK

on:
  workflow_dispatch:  # Manual trigger

jobs:
  build:
    runs-on: ubuntu-latest
    
    steps:
      - name: Checkout code
        uses: actions/checkout@v3
        
      - name: Setup Node.js
        uses: actions/setup-node@v3
        with:
          node-version: 18
          
      - name: Setup Expo and EAS
        uses: expo/expo-github-action@v8
        with:
          eas-version: latest
          token: ${{ secrets.EXPO_TOKEN }}
          
      - name: Install dependencies
        working-directory: ./USG_app
        run: npm install
        
      - name: Build Android APK
        working-directory: ./USG_app
        run: eas build --platform android --profile preview --non-interactive --no-wait
```

Then:
1. Go to GitHub repo → Actions tab
2. Select "Build Android APK" workflow
3. Click "Run workflow"
4. Wait for completion

---

## Why This Happens

The error `git clone exited with non-zero code: 128` occurs when:
1. **Large repository**: Your repo includes backend/frontend (~500MB+)
2. **Symlinks**: Laravel storage symlinks in backend
3. **Git LFS**: Large binary files tracked by Git LFS
4. **File permissions**: Windows file permission issues

**Solution**: Build from GitHub (web dashboard or Actions) bypasses local git issues.

---

## Quick Status Check

### Latest Commit: `ebb60ee`
✅ Google Sign-In removed from code
✅ All packages cleaned
✅ Code pushed to GitHub

### Next Step
👉 **Go to Expo Dashboard and start build**: https://expo.dev/accounts/emnl1215s-team/projects/uevent/builds

---

## Expected Result

After build completes:
- ✅ New APK without Google Sign-In button
- ✅ Build from latest commit (ebb60ee)
- ✅ Email/password authentication only
- ✅ All features working

---

## If Build Fails on Dashboard

If the web dashboard build also fails:

### Check 1: Repository Size
```bash
cd d:\Ueventtrack\Ueventtrack_2
git count-objects -vH
```

If > 500MB, consider splitting repos.

### Check 2: Git LFS
```bash
git lfs ls-files
```

If many large files, they may cause timeout.

### Check 3: Use Separate Repo
Create a new repo with only USG_app:
```bash
cd C:\temp
git clone --depth 1 https://github.com/Kentmanalo-uk/ueventtrack.git
cd ueventtrack
git filter-branch --subdirectory-filter USG_app
git remote set-url origin [NEW_REPO_URL]
git push -u origin main
```

Then build from new repo.

---

## Support

**Expo Dashboard**: https://expo.dev/accounts/emnl1215s-team/projects/uevent
**Current Code Status**: ✅ Ready (commit ebb60ee)
**Build Status**: ⏳ Needs to be triggered from web

👉 **ACTION: Open Expo Dashboard and start the build**
