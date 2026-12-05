# Fines System Troubleshooting Guide

## Overview
The fines system automatically generates fines when students check in late to events. This guide helps diagnose and fix common issues.

## How Fines Are Generated

### Automatic Generation
Fines are **automatically created** when:
1. A student checks in to an event
2. The check-in time is after the event start time
3. The system marks their attendance as "late"
4. A ₱50.00 fine is immediately created

**Code Location:** `backend/app/Http/Controllers/AttendanceController.php` (lines 86-98)

### Manual Generation Commands
You can also generate fines manually using artisan commands:

```bash
# Sync all late attendances (create missing fines)
php artisan fines:sync-late

# Dry run to see what would be created
php artisan fines:sync-late --dry-run

# Generate fines for completed events
php artisan fines:calculate

# Diagnose the fines system
php artisan fines:diagnose
```

## Common Issues & Solutions

### Issue 1: "No data showing in fines table"

**Possible Causes:**
1. ✅ **System is working, but all fines are paid/filtered out**
   - Solution: Check the "All" filter to see all fines regardless of status
   - Run: `php artisan fines:diagnose` to see breakdown

2. ❌ **No late attendances exist**
   - Solution: Verify students are actually checking in late
   - Run: `SELECT COUNT(*) FROM attendances WHERE status = 'late'`

3. ❌ **Fines not being created automatically**
   - Solution: Check the AttendanceController code is properly creating fines
   - Verify the check-in process is working

4. ❌ **API authentication issues**
   - Solution: Check browser console for 401/403 errors
   - Verify JWT token is valid

### Issue 2: "Late attendances exist but no fines"

**Solution:**
```bash
# Check for mismatches
php artisan fines:diagnose

# Create missing fines
php artisan fines:sync-late
```

### Issue 3: "Frontend shows empty even with data"

**Debugging Steps:**
1. Open browser Developer Tools (F12)
2. Go to Console tab
3. Look for error messages
4. Check the Network tab for failed API requests

**Common frontend issues:**
- CORS errors: Check backend CORS configuration
- Authentication errors: Token expired or invalid
- API endpoint mismatch: Verify API URL in `frontend/src/api/axios.js`

## Database Schema

### Fines Table Structure
```sql
CREATE TABLE fines (
    id BIGINT PRIMARY KEY,
    student_id BIGINT,
    event_id BIGINT,
    academic_year_id BIGINT NULL,
    semester ENUM('1st', '2nd', 'summer') NULL,
    period ENUM('morning_in', 'morning_out', 'afternoon_in', 'afternoon_out'),
    violation_type ENUM('absent', 'late', 'incomplete'),
    amount DECIMAL(8,2),
    original_amount DECIMAL(8,2) NULL,
    discount_amount DECIMAL(8,2) DEFAULT 0,
    discount_percentage DECIMAL(5,2) DEFAULT 0,
    discount_reason VARCHAR(255) NULL,
    discount_approved_by BIGINT NULL,
    discount_applied_at TIMESTAMP NULL,
    payment_status ENUM('unpaid', 'paid', 'waived') DEFAULT 'unpaid',
    paid_at TIMESTAMP NULL,
    waived_by BIGINT NULL,
    waiver_reason TEXT NULL,
    description TEXT NULL,
    notes TEXT NULL,
    created_at TIMESTAMP,
    updated_at TIMESTAMP
);
```

### Fine Amounts
- **Late arrival:** ₱50.00
- **Absence:** ₱100.00 (not currently implemented)
- **Incomplete attendance:** Varies (not currently implemented)

## API Endpoints

### Get All Fines
```
GET /api/fines
Query params: ?status=unpaid|paid|waived
Response: { data: [ { id, student, event, amount, ... } ] }
```

### Get Statistics
```
GET /api/fines/statistics
Response: {
    total_unpaid: 0.00,
    total_paid: 50.00,
    count_unpaid: 0,
    count_paid: 1,
    ...
}
```

### Mark as Paid
```
POST /api/fines/{id}/pay
```

### Waive Fine
```
POST /api/fines/{id}/waive
Body: { reason: "..." }
```

### Apply Discount
```
POST /api/fines/{id}/discount
Body: { percentage: 20, reason: "..." }
```

## Diagnostic Commands

### Quick Health Check
```bash
php artisan fines:diagnose
```

This command shows:
- Total students, events, attendances
- Fine counts by status (unpaid/paid/waived)
- Fine counts by violation type
- Mismatch detection (late attendances without fines)
- Recent fines list

### Detailed Investigation
```bash
# Check database directly
php artisan db:show fines
php artisan db:table fines

# Or use MySQL directly
mysql -u root -p
USE UE;
SELECT * FROM fines;
SELECT * FROM attendances WHERE status = 'late';
```

## Testing the System

### Create Test Data
```bash
# 1. Create a test event
# 2. Set the event start time to NOW
# 3. Wait 5 minutes
# 4. Have a student check in (will be late)
# 5. Verify fine was created:

php artisan fines:diagnose
```

### Verify API Response
```bash
# Test the API directly
curl -X GET http://localhost:8000/api/fines \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Accept: application/json"
```

## Frontend Enhancements

The frontend has been improved with:
1. ✅ Better error logging in console
2. ✅ Empty state messages
3. ✅ Filter controls for status
4. ✅ Program and search filters
5. ✅ Debug logging for API responses

**Check browser console for:**
- `Fines API raw response:` - Shows the raw API data
- `Filter applied:` - Current filter state
- `Processed fines list:` - Parsed data array
- `Fines count:` - Number of fines loaded

## Production Deployment

### Pre-deployment Checklist
1. ✅ Run migrations: `php artisan migrate`
2. ✅ Test fines generation: `php artisan fines:sync-late --dry-run`
3. ✅ Verify API endpoints work
4. ✅ Check CORS configuration
5. ✅ Test frontend loading

### Post-deployment
```bash
# Sync any missing fines
php artisan fines:sync-late

# Generate diagnostic report
php artisan fines:diagnose > fines-report.txt
```

## Support

If issues persist:
1. Run `php artisan fines:diagnose` and save the output
2. Check browser console for JavaScript errors
3. Check Laravel logs: `storage/logs/laravel.log`
4. Verify database connection and migrations
5. Check API authentication is working

## Recent Changes (December 2026)

- ✅ Added automatic fine generation on late check-in
- ✅ Added `fines:diagnose` command
- ✅ Added `fines:sync-late` command
- ✅ Enhanced frontend logging
- ✅ Improved empty state handling
- ✅ Added comprehensive filtering options
