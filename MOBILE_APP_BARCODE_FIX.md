# Mobile App - Dynamic Barcode Fix Guide

## Problem
The mobile app scans the event barcode but sends the wrong data format to the API, resulting in "Event Not Found" error.

**Current behavior:**
- App scans barcode and gets numeric value like "150120282470"
- Sends to API as `event_id: 150120282470`
- Backend can't find event with that ID

**Root cause:**
The barcode contains a base64-encoded token (e.g., `RVZFTlQtMzd8MTczMzI0ODcwMH...`), but the scanner might be reading just the display numbers below the barcode instead of the encoded data.

## Solution

### Option 1: Update Mobile App to Send `event_barcode` Parameter (Recommended)

#### File to modify:
Look for the check-in API call in your Flutter/React Native code. It's likely in a file like:
- `lib/services/attendance_service.dart` (Flutter)
- `src/services/attendance.js` (React Native)
- Or similar path

#### Change needed:

**Before:**
```dart
// Current code - WRONG
final response = await http.post(
  Uri.parse('$baseUrl/api/attendance/checkin'),
  headers: {'Content-Type': 'application/json'},
  body: jsonEncode({
    'event_id': scannedEventCode,  // ❌ This sends as event_id
    'student_identifier': studentBarcode,
    'verification_method': 'barcode',
  }),
);
```

**After:**
```dart
// Fixed code - CORRECT
final response = await http.post(
  Uri.parse('$baseUrl/api/attendance/checkin'),
  headers: {'Content-Type': 'application/json'},
  body: jsonEncode({
    'event_barcode': scannedEventCode,  // ✅ Changed to event_barcode
    'student_identifier': studentBarcode,
    'verification_method': 'barcode',
  }),
);
```

#### Additional: Detect barcode type

Add logic to distinguish between event barcodes and student barcodes:

```dart
bool isEventBarcode(String scanned) {
  // Event barcodes are base64 encoded (long strings with letters and numbers)
  // or start with "EVENT-"
  if (scanned.startsWith('EVENT-')) return true;
  if (scanned.length > 50 && RegExp(r'^[A-Za-z0-9+/=]+$').hasMatch(scanned)) return true;
  return false;
}

bool isStudentBarcode(String scanned) {
  // Student barcodes typically start with "STUDENT-" or are student IDs
  return scanned.startsWith('STUDENT-') || 
         scanned.startsWith('2023-') || 
         scanned.startsWith('2024-');
}

// In your scan handler:
void handleBarcodeScan(String scanned) {
  if (isEventBarcode(scanned)) {
    // This is an event barcode - store for check-in
    setState(() {
      currentEventBarcode = scanned;
      // Show: "Event identified. Now scan your student ID."
    });
  } else if (isStudentBarcode(scanned)) {
    // This is a student barcode - perform check-in
    performCheckin(
      eventBarcode: currentEventBarcode,
      studentIdentifier: scanned,
    );
  } else {
    showError("Unknown barcode format");
  }
}
```

### Option 2: Use QR Code Instead of Barcode (Alternative)

If CODE128 barcode scanning continues to have issues, switch to QR codes which handle base64 strings better.

#### Change frontend barcode component:

```jsx
// In BarcodeModal.jsx
import QRCode from 'react-qr-code';  // npm install react-qr-code

// Replace Barcode component with:
<QRCode
  value={barcodeValue}
  size={200}
  level="M"
  style={{ height: "auto", maxWidth: "100%", width: "100%" }}
/>
```

QR codes have better support for long alphanumeric strings and are more reliable for base64 tokens.

## Testing the Fix

### Test 1: Generate a barcode
1. Open web admin panel
2. Go to Events → Select event → View Barcode
3. Note the token shown (should be a long string)

### Test 2: Scan with mobile app
1. Open mobile app
2. Scan the event barcode
3. Check what value is captured (add console.log/print statement)
4. Verify it matches the token from web admin

### Test 3: Send to API
1. After scanning, check the network request
2. Verify the request body contains:
   ```json
   {
     "event_barcode": "RVZFTlQtMzd8MTczMzI0ODcwMH...",
     "student_identifier": "2023-00001",
     "verification_method": "barcode"
   }
   ```

### Test 4: Successful check-in
Expected API response:
```json
{
  "message": "Check-in successful",
  "attendance": {
    "id": 123,
    "student_id": 456,
    "event_id": 37,
    "time_in": "2026-12-03 15:30:00"
  }
}
```

## Backend Changes Already Implemented

The backend now supports:

1. **New format:** `event_barcode` parameter with dynamic token
2. **Legacy format:** `event_id` parameter with numeric ID (for old app versions)
3. **Error detection:** Detects when large numeric values are sent as event_id and returns helpful error

### API Endpoint

```
POST /api/attendance/checkin
Content-Type: application/json

{
  "event_barcode": "BASE64_ENCODED_TOKEN",  // New - for dynamic barcodes
  // OR
  "event_id": 37,                           // Legacy - for static event IDs
  
  "student_identifier": "STUDENT_BARCODE_OR_ID",
  "verification_method": "barcode",
  "location_lat": 10.1234,                  // optional
  "location_lng": 120.5678                  // optional
}
```

### Response Codes

| Code | Meaning | Action |
|------|---------|--------|
| 200 | Success | Show success message |
| 400 | Barcode format error | Show "Please update app" message |
| 404 | Event not found | Show "Invalid event" message |
| 422 | Expired barcode | Show "Barcode expired, ask organizer to refresh" |
| 429 | Rate limit | Show "Too many attempts, wait a moment" |

## Temporary Workaround (Until Mobile App is Updated)

For immediate testing, you can temporarily modify the backend to accept the numeric display value and map it back to the event:

**NOT RECOMMENDED FOR PRODUCTION** - This defeats the purpose of dynamic barcodes!

```php
// In AttendanceController.php (temporary hack)
if (is_numeric($eventId) && $eventId > 10000) {
    // Try to find event by checking recent barcode generations
    $event = Event::whereNotNull('dynamic_barcode_token')
        ->where('dynamic_barcode_expires_at', '>', now())
        ->orderBy('updated_at', 'desc')
        ->first();
    
    if ($event) {
        $eventId = $event->id;
        // Continue with check-in...
    }
}
```

## Summary

1. **Quick fix:** Change `event_id` to `event_barcode` in mobile app API call
2. **Better fix:** Add barcode type detection logic
3. **Alternative:** Switch to QR codes for better compatibility
4. **Backend:** Already updated to handle both formats

The mobile app needs an update to properly support the new dynamic barcode security feature.
