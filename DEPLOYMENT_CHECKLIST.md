# Deployment Checklist - Active Academic Year & Session Support

## Pre-Deployment Verification ✓

### Local Testing Required
- [ ] Test Active Academic Year change as admin
- [ ] Verify non-admin users cannot see System tab
- [ ] Test attendance check-in with session detection
- [ ] Verify database migration rollback works (if needed)
- [ ] Check console for any frontend errors

### Code Review
- [x] Migration file created and tested locally
- [x] Backend routes added and protected
- [x] Frontend UI integrated into existing SettingsModal
- [x] Session detection logic implemented
- [x] Models updated with fillable fields
- [x] Changes committed and pushed to main

## Production Deployment Steps

### 1. Backup Current Production
```bash
# SSH into server
ssh your-user@ueventtrack.online

# Backup database
cd /path/to/project
mysqldump -u your_user -p ueventtrack_db > backup_$(date +%Y%m%d_%H%M%S).sql

# Backup current code (optional)
tar -czf backup_code_$(date +%Y%m%d_%H%M%S).tar.gz backend/ frontend/
```

### 2. Pull Latest Changes
```bash
cd /path/to/project
git pull origin main
```

### 3. Backend Updates
```bash
cd backend

# Install any new dependencies (if any)
composer install --no-dev --optimize-autoloader

# Run migration
php artisan migrate

# Clear caches
php artisan config:clear
php artisan cache:clear
php artisan route:clear
php artisan view:clear

# Optimize for production
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

### 4. Frontend Updates
```bash
cd ../frontend

# Install any new dependencies (if any)
npm install

# Build for production
npm run build

# If using a separate build directory, copy files
# cp -r dist/* /var/www/html/ueventtrack/
```

### 5. Restart Services
```bash
# Restart web server (choose your server)
sudo systemctl restart apache2
# OR
sudo systemctl restart nginx

# Restart PHP-FPM if using it
sudo systemctl restart php8.1-fpm  # Adjust version as needed

# If using queue workers
php artisan queue:restart
```

### 6. Post-Deployment Verification

#### Backend Tests
```bash
# Test API endpoints
curl -X GET https://ueventtrack.online/api/settings/system
curl -X GET https://ueventtrack.online/api/settings/active-academic-year
```

#### Frontend Tests
- [ ] Login as admin user
- [ ] Click profile dropdown → Settings
- [ ] Verify "System" tab appears
- [ ] Check active academic year is displayed
- [ ] Try changing academic year
- [ ] Verify success toast appears
- [ ] Login as regular user - System tab should NOT appear
- [ ] Test event check-in functionality still works

#### Database Verification
```bash
# Check new columns exist
php artisan tinker
>>> DB::select("SHOW COLUMNS FROM events LIKE 'has_sessions'");
>>> DB::select("SHOW COLUMNS FROM attendances LIKE 'session'");
>>> exit
```

## Rollback Plan (If Issues Occur)

### Quick Rollback
```bash
# Rollback migration
cd backend
php artisan migrate:rollback --step=1

# Revert code
git reset --hard HEAD~1
git push origin main --force

# Clear caches
php artisan config:clear
php artisan cache:clear
php artisan route:clear

# Rebuild frontend with previous code
cd ../frontend
npm run build

# Restart services
sudo systemctl restart apache2  # or nginx
```

### Restore Database Backup
```bash
mysql -u your_user -p ueventtrack_db < backup_YYYYMMDD_HHMMSS.sql
```

## Known Considerations

### Feature Dependencies
- Active Academic Year setting requires at least one academic year in database
- Session support is optional per event (has_sessions flag)
- Existing events default to has_sessions=false (single-day events)
- Existing attendances default to session='full_day'

### Performance Notes
- Migration adds 12 new columns (8 to events, 9 to attendances)
- No heavy data transformations - should be quick
- Indexes are not added yet - monitor query performance

### Security
- System settings are admin-only (middleware protected)
- Routes use auth:sanctum middleware
- Frontend checks user.role === 'admin'

## Future Enhancements Noted

### Next Phase Development
1. **Event Form Update**
   - Add session toggle in create/edit event forms
   - Show morning/afternoon time pickers when sessions enabled
   - Validate session times (morning before afternoon)

2. **Attendance UI Updates**
   - Display session badges on attendance records
   - Show morning/afternoon status separately
   - Update attendance reports with session breakdown

3. **Dashboard Updates**
   - Show active academic year indicator
   - Session-wise attendance statistics

4. **Performance Optimization**
   - Add indexes on session and status columns if needed
   - Consider caching active academic year setting

## Support Contacts
- Database issues: Check Laravel logs at `storage/logs/laravel.log`
- Frontend errors: Check browser console
- Server issues: Check web server error logs

## Deployment Date
**Planned:** _________________
**Completed:** _________________
**Deployed By:** _________________

## Sign-off
- [ ] Database backup completed
- [ ] Migration successful
- [ ] Frontend build successful
- [ ] Admin testing passed
- [ ] User testing passed
- [ ] No console errors
- [ ] Production verified working

---
**Notes:**
