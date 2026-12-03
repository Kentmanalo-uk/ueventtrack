# Quick Deployment Steps for Hostinger

## What Changed (Latest Update)
✅ **Barcode Auto-Refresh Reverted**
- Barcodes now stay the same for the entire event (don't change after scan)
- Only expire after 15 minutes
- Manual refresh button still available

Commit: `3fe62f4` - "revert: Remove auto-refresh barcode behavior"

---

## Fast Track Deployment (5 Minutes)

### Option 1: Using Hostinger Terminal (Recommended)

1. **Open Hostinger Terminal**
   - Login → Hosting → Advanced → Terminal

2. **Navigate & Pull Latest Code**
   ```bash
   cd public_html  # or ~/domains/ueventtrack.online/public_html
   git pull origin main
   ```

3. **Clear Laravel Caches**
   ```bash
   cd backend
   php artisan config:clear
   php artisan cache:clear
   php artisan route:clear
   php artisan view:clear
   ```

4. **Rebuild Frontend**
   ```bash
   cd ../frontend
   npm install
   npm run build
   ```

5. **Clear Your Browser**
   - Press `Ctrl + Shift + R` (hard refresh)
   - Or `Ctrl + F5`

6. **Test**
   - Open an event barcode
   - Scan it multiple times
   - Barcode should NOT change between scans

---

### Option 2: Using Helper Scripts (If SSH Not Available)

If you have web access but no SSH:

1. **Visit**: `https://ueventtrack.online/clear-cache.php`
   - This will clear all Laravel caches
   - You'll see: "✅ All caches cleared successfully!"

2. **Clear Browser Cache**
   - Press `Ctrl + Shift + R`

3. **Test the Changes**

---

### Option 3: Hostinger Git Auto-Deploy

If Hostinger has Git integration enabled:

1. Go to **Hostinger Panel** → **Git Version Control**
2. Click **Pull Changes** or **Deploy**
3. Wait 1-2 minutes
4. Clear Laravel caches using Option 2 above
5. Hard refresh your browser

---

## Verification Steps

After deployment, check:

1. **Backend Updated?**
   ```bash
   cd backend
   git log -1
   # Should show: 3fe62f4 revert: Remove auto-refresh barcode behavior
   ```

2. **Frontend Updated?**
   - Open an event barcode
   - Look at the instructions text
   - Should say: "Barcode remains valid for 15 minutes"
   - Should NOT say: "automatically changes after each scan"

3. **Barcode Behavior Correct?**
   - Open barcode modal
   - Note the token number
   - Scan the barcode with mobile app
   - **The barcode should stay the same** (not refresh)
   - Scan it again - still the same barcode
   - Only changes if you click "Refresh Now" button

---

## Common Issues

### "Git pull not working"
```bash
# Reset to remote state
git fetch origin
git reset --hard origin/main
```

### "npm not found"
Build locally and upload:
```bash
# On your local machine:
cd frontend
npm run build

# Upload frontend/dist/ folder via FTP to production
```

### "Cache still not clearing"
Visit the helper script:
```
https://ueventtrack.online/clear-cache.php
```

### "Changes not showing in browser"
Hard refresh:
- Chrome/Edge: `Ctrl + Shift + R`
- Or F12 → Right-click refresh → "Empty Cache and Hard Reload"

---

## Need More Help?

See full guide: `HOSTINGER_DEPLOYMENT_GUIDE.md`

---

## Security Note

After successful deployment, delete these files:
```bash
rm backend/public/clear-cache.php
rm backend/public/check-database.php
```

They were only for debugging during deployment.

---

**Latest Commit:** `3fe62f4`
**Deployed:** [Date will be filled after deployment]
**Status:** Ready for production ✅
