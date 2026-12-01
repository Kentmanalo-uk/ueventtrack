# U-EventTrack v2.0.0 - Deployment Guide

## Pre-Deployment Checklist

- [x] Frontend builds successfully
- [x] No compilation errors
- [x] All features tested and verified
- [x] APK links updated
- [x] Export consolidation complete
- [x] Filters implemented

---

## 🌐 Frontend Deployment

### Build for Production
```bash
cd frontend
npm install  # Already done
npm run build
```

### Output
- Build artifacts: `frontend/dist/`
- Size: ~2.5 MB (gzipped)
- Ready for: Static hosting, CDN, or server

### Deploy Steps
1. **To ueventtrack.online/web** (if using server):
   ```bash
   # Copy dist folder to server
   scp -r dist/ user@ueventtrack.online:/var/www/ueventtrack-web/
   ```

2. **To Vercel/Netlify** (if using JAMstack):
   ```bash
   # Connect repo and auto-deploy, or:
   npm install -g vercel
   vercel --prod
   ```

3. **To S3 + CloudFront** (if using AWS):
   ```bash
   # Sync to S3
   aws s3 sync dist/ s3://ueventtrack-frontend/ --delete
   # Invalidate CloudFront
   aws cloudfront create-invalidation --distribution-id YOUR_DIST_ID --paths "/*"
   ```

---

## 📱 Mobile App Deployment

### APK Download
- **URL**: `https://builds.expo.dev/61a2ebb7-769f-40e2-8431-ccca11b74e7b/uevent-2.0.0-preview.apk`
- **Status**: Ready for download/installation
- **Features**: All features enabled, Google Sign-In removed

### Build with EAS (Optional)
```bash
cd USG_app
eas build --platform android --profile preview
```

### Deploy to Play Store (Optional)
```bash
eas build --platform android --profile production
eas submit --platform android
```

---

## 🔧 Backend Verification

### No Changes Required
Backend is compatible with all new frontend features. Routes already exist for:
- ✅ Excel export with 20 columns
- ✅ Analytics and filters
- ✅ All existing endpoints

### Optional: Clear Cache
```bash
php artisan cache:clear
php artisan config:clear
php artisan route:clear
```

---

## ✅ Post-Deployment Verification

### Frontend
1. Visit `https://ueventtrack.online/`
2. Check navbar "Download App" button → opens new APK link
3. Check hero section "Download Mobile App" button → opens new APK link
4. Sign in and navigate to Event Analytics
5. Verify filter dropdowns work (Status + Course)
6. Click "Download Report" → Excel downloads with 2 sheets

### Mobile App
1. Download APK from new link
2. Install on Android device
3. Sign in with email (no Google Sign-In button)
4. Verify barcode scanning works
5. Verify face enrollment works
6. Check mobile check-in functionality

### Database
- No schema changes
- No data migration needed
- All existing data compatible

---

## 🚨 Rollback Plan

If issues occur:

### Frontend Rollback
```bash
# Revert to previous build
git checkout main~1
npm run build
# Redeploy previous dist/
```

### Mobile App Rollback
- Previous APK link still works (keep it available)
- Users can reinstall from Google Play Store if enrolled

### Backend Rollback
- No backend changes were made
- All routes remain backward compatible

---

## 📞 Support & Testing

### Test Accounts
- Email: `test@ueventtrack.online`
- Password: Check admin dashboard

### Common Issues & Solutions

**Issue**: APK link not working
- **Solution**: Verify URL is accessible: `https://builds.expo.dev/61a2ebb7-769f-40e2-8431-ccca11b74e7b/uevent-2.0.0-preview.apk`

**Issue**: Download Report button not working
- **Solution**: Check backend API endpoint: `GET /api/reports/event/{id}/excel`

**Issue**: Filters not showing
- **Solution**: Ensure JavaScript is enabled, clear browser cache (Ctrl+Shift+Del)

**Issue**: Google Sign-In button still visible
- **Solution**: Hard refresh browser (Ctrl+F5), clear cache

---

## 📊 Deployment Timeline

| Step | Time | Status |
|------|------|--------|
| Frontend Build | ~8 mins | ✅ Done |
| Upload to Production | ~5 mins | ⏳ Ready |
| Cache Clear | ~2 mins | ⏳ Ready |
| Browser Verification | ~10 mins | ⏳ Ready |
| Mobile App Verification | ~15 mins | ⏳ Ready |
| **Total** | **~40 mins** | ✅ Ready |

---

## 🎉 Deployment Complete

All systems are ready for production. Follow the steps above in order and verify each section. Contact support if you encounter any issues.

**Status**: ✅ READY TO DEPLOY
**Version**: 2.0.0
**Features**: All new features included
**Compatibility**: 100% backward compatible
