# Debug Barcode Check-In Failure

## Mobile App Flow (What You're Doing)

```
1. Open Scanner
   ├─ BarcodeScanner.jsx opens camera
   └─ Waits for scan

2. Scan EVENT-123 barcode
   ├─ handleScan(barcodeData="EVENT-123")
   └─ processCheckin("EVENT-123", "barcode")

3. processCheckin() in checkin.js
   ├─ Parse: eventId = "123"
   ├─ Create payload: { event_id: "123", student_identifier: "authenticated" }
   ├─ POST /api/checkin
   └─ Wait for response

4. Backend AttendanceController.php
   ├─ Receive event_id="123"
   ├─ Find Event(123) ✓
   ├─ Get authenticated user ← **THIS IS WHERE IT FAILS**
   └─ ...rest of logic
```

## Likely Problems

### Problem 1: Backend Not Deployed ⚠️
The fix is in GitHub but NOT on ueventtrack.online server.

**Check:**
```bash
# SSH into your server
ssh user@ueventtrack.online

# Check if latest code is deployed
cd /path/to/project
git log --oneline -1
# Should show: "fix: use correct user-student relationship"

# If not, pull latest:
git pull origin main
php artisan config:clear
php artisan cache:clear
```

### Problem 2: API URL Wrong
Mobile app pointing to wrong server.

**Check in `USG_app/src/config/api.jsx`:**
```javascript
export const API_BASE_URL = 'https://ueventtrack.online/api';  // ← Should be this
// NOT: 'http://10.54.162.26:8000/api'
```

### Problem 3: Student Not Linked to User
Student record not linked to the authenticated user.

**Check in database:**
```sql
-- Find your user
SELECT id, email, role, student_record_id FROM users WHERE email='your-email@example.com';

-- Check if student_record_id is NOT NULL and exists
SELECT id, email, first_name, last_name, status FROM students WHERE id=YOUR_STUDENT_RECORD_ID;
```

If `student_record_id` is NULL, link them:
```sql
-- Find the matching student
SELECT id, email FROM students WHERE email='your-email@example.com';

-- Update the user
UPDATE users SET student_record_id=STUDENT_ID WHERE id=USER_ID;
```

### Problem 4: Student Status Not Active
Student record might be inactive.

**Check:**
```sql
SELECT student_id, first_name, last_name, status, archived FROM students WHERE id=YOUR_STUDENT_ID;
-- Status should be 'active' and archived should be 0
```

## Step-by-Step Debug

### 1. Check Mobile App Logs
```
Open mobile app
Open Scanner
Scan barcode
Watch console for logs showing:
  - "processCheckin called with: { barcodeData: "EVENT-123" }"
  - "Processing check-in with event_id: 123"
  - "Sending check-in request with event_id: 123"
  - Response: success or error message
```

### 2. Check Backend API Response
Use Postman or curl:

```bash
# Get your JWT token first (login)
curl -X POST https://ueventtrack.online/api/login \
  -H "Content-Type: application/json" \
  -d '{
    "email": "student@example.com",
    "password": "your-password"
  }'

# Get token from response: token

# Test check-in
curl -X POST https://ueventtrack.online/api/checkin \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN_HERE" \
  -d '{
    "event_id": "1",
    "student_identifier": "authenticated",
    "verification_method": "barcode"
  }'

# Response should show:
# Success: { "attendance": {...}, "message": "Check-in successful.", ... }
# Error: { "message": "...", "error": "..." }
```

### 3. Check Backend Logs
```bash
ssh user@ueventtrack.online
tail -100 /path/to/storage/logs/laravel.log | grep -i "check-in\|checkin\|student\|authenticated"

# Look for:
- "Attempting authenticated check-in" (should show user_id and student_record_id)
- "Check-in successful" (success!)
- "STUDENT_RECORD_NOT_FOUND" (student not linked)
- "UNAUTHENTICATED" (no JWT token)
- "INVALID_ROLE" (not a student)
```

## Deployment Checklist

```
[ ] Latest code pulled to ueventtrack.online
[ ] PHP cache cleared
[ ] Laravel cache cleared  
[ ] Mobile app API pointing to https://ueventtrack.online/api
[ ] Student account linked to user record (student_record_id NOT NULL)
[ ] Student status is 'active'
[ ] Mobile app can scan barcode
[ ] Backend receives check-in request
[ ] Backend returns success response
```

## Quick Fixes to Try

**Fix 1: Deploy Backend**
```bash
ssh user@ueventtrack.online
cd /path/to/project
git pull origin main
php artisan config:clear
php artisan cache:clear
php artisan optimize
```

**Fix 2: Fix Mobile App API URL**
Change in `USG_app/src/config/api.jsx`:
```javascript
export const API_BASE_URL = 'https://ueventtrack.online/api';
```
Then rebuild APK.

**Fix 3: Link Student to User**
```sql
UPDATE users 
SET student_record_id = (
  SELECT id FROM students WHERE email = users.email LIMIT 1
)
WHERE student_record_id IS NULL AND role = 'student';
```

**Fix 4: Activate Student**
```sql
UPDATE students SET status = 'active' WHERE student_id = 'YOUR_ID';
```

## Most Likely Solution

**99% chance: Backend not deployed to ueventtrack.online**

Do this:
```bash
ssh user@ueventtrack.online
cd /var/www/html/ueventtrack  # or your project path
git pull origin main
php artisan cache:clear
# That's it!
```

Then try scanning again from the mobile app.
