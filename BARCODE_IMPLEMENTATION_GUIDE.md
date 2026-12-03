# Dynamic Event Barcode Implementation Guide

## Overview
The dynamic event barcode system prevents cheating by generating time-limited tokens that change every 15 minutes.

## How It Works

### Backend (Already Implemented ✅)
1. **EventDynamicBarcodeService** generates HMAC-SHA256 signed tokens
2. **EventController** provides two endpoints:
   - `GET /api/events/{id}/barcode` - Get/generate dynamic barcode
   - `POST /api/events/{id}/barcode/refresh` - Force refresh barcode
3. **AttendanceController** validates event barcodes during check-in

### Frontend Web (Already Implemented ✅)
1. **BarcodeModal** component shows dynamic barcode with:
   - Real-time countdown timer
   - Auto-refresh every 15 minutes
   - Manual refresh button
   - Security warnings

## Mobile App Implementation Required

### Current Flow (Old - Static Event ID)
```
Student scans barcode → Gets EVENT_ID (e.g., "37") → Sends to API
API: POST /api/attendance/checkin
{
  "event_id": 37,
  "student_identifier": "STUDENT_BARCODE",
  "verification_method": "barcode"
}
```

### New Flow (Dynamic Event Barcode)
```
Student scans event barcode → Gets ENCRYPTED_TOKEN → Sends to API
API: POST /api/attendance/checkin
{
  "event_barcode": "BASE64_ENCODED_TOKEN_HERE",
  "student_identifier": "STUDENT_BARCODE",
  "verification_method": "barcode"
}
```

### Mobile App Changes Needed

#### 1. Update Check-in API Call
**File**: Mobile app's attendance/check-in service

**Before:**
```dart
// Old way - sending event_id directly
final response = await http.post(
  Uri.parse('$baseUrl/api/attendance/checkin'),
  body: {
    'event_id': eventId,  // Static event ID
    'student_identifier': studentBarcode,
    'verification_method': 'barcode',
  }
);
```

**After:**
```dart
// New way - sending event_barcode token
final response = await http.post(
  Uri.parse('$baseUrl/api/attendance/checkin'),
  body: {
    'event_barcode': scannedEventBarcode,  // Dynamic token from scan
    'student_identifier': studentBarcode,
    'verification_method': 'barcode',
  }
);
```

#### 2. Barcode Format Recognition
The app should recognize the token format:
- **Dynamic token**: Long base64 string (e.g., `RVZFTlQtMzd8MTczMzI0ODcwMH...`)
- **Legacy event ID**: Short numeric string (e.g., `EVENT-37` or just `37`)

```dart
bool isDynamicEventBarcode(String scanned) {
  // Dynamic barcodes are long base64 strings
  return scanned.length > 50 && !scanned.startsWith('STUDENT-');
}

// In scanning logic:
if (isDynamicEventBarcode(scannedCode)) {
  // This is an event barcode - use for event identification
  eventBarcode = scannedCode;
} else {
  // This is a student barcode - use for student identification
  studentIdentifier = scannedCode;
}
```

#### 3. Two-Step Scan Process
1. **Scan 1**: Student scans EVENT barcode (from screen/tablet at entrance)
2. **Scan 2**: Student scans their STUDENT barcode (from their profile)

```dart
// Step 1: Scan event barcode
String? eventBarcode;
void scanEventBarcode() async {
  final result = await scanner.scan();
  if (isDynamicEventBarcode(result)) {
    eventBarcode = result;
    // Show: "Event identified. Now scan your student barcode."
  }
}

// Step 2: Scan student barcode
void scanStudentBarcode() async {
  final result = await scanner.scan();
  if (!isDynamicEventBarcode(result)) {
    // Send check-in request
    await checkIn(
      eventBarcode: eventBarcode,
      studentIdentifier: result,
    );
  }
}
```

## API Response Handling

### Success Response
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

### Error Responses

#### Expired Event Barcode
```json
{
  "error": "TOKEN_EXPIRED",
  "message": "Event barcode has expired and been refreshed. Please scan the new barcode."
}
```
**Mobile action**: Show error, ask student to scan the latest barcode from the display

#### Invalid Event Barcode
```json
{
  "error": "INVALID_EVENT_BARCODE",
  "message": "Invalid event barcode. Please scan the latest barcode displayed by the organizer."
}
```

#### Rate Limit
```json
{
  "error": "RATE_LIMIT_EXCEEDED",
  "message": "Too many check-in attempts. Please wait a moment."
}
```

## Testing

### Test Dynamic Barcode Generation
```bash
# Terminal 1: Get event barcode
curl http://localhost:8000/api/events/37/barcode

# Response:
{
  "token": "RVZFTlQtMzd8MTczMzI0ODcwMHxSYW5kb21TdHJpbmd8U2lnbmF0dXJl",
  "expires_at": "2026-12-03 16:00:00",
  "remaining_minutes": 15,
  "message": "Dynamic event barcode. This code changes every 15 minutes."
}
```

### Test Check-in with Dynamic Barcode
```bash
# Terminal 2: Use the token from above
curl -X POST http://localhost:8000/api/attendance/checkin \
  -H "Content-Type: application/json" \
  -d '{
    "event_barcode": "RVZFTlQtMzd8MTczMzI0ODcwMHxSYW5kb21TdHJpbmd8U2lnbmF0dXJl",
    "student_identifier": "2023-00001",
    "verification_method": "barcode"
  }'
```

## Event Status Auto-Update

Events automatically transition:
- **upcoming** → **ongoing** (when start_time is reached)
- **ongoing** → **completed** (when end_time is passed)

This runs every 5 minutes via Laravel scheduler. To test manually:
```bash
php artisan events:update-statuses
```

**Note**: For production, ensure Laravel scheduler is running:
```bash
# Add to crontab
* * * * * cd /path-to-project/backend && php artisan schedule:run >> /dev/null 2>&1
```

## Security Features

1. **Time-Limited Tokens**: Expire after 15 minutes
2. **HMAC Signature**: Prevents token forgery
3. **Token Rotation**: Old tokens are invalidated when new ones generate
4. **Rate Limiting**: Max 5 check-in attempts per minute per IP
5. **Cooldown Period**: 5-minute cooldown after too many failed attempts

## Backward Compatibility

The system supports both methods:
- **New**: Send `event_barcode` (dynamic token)
- **Old**: Send `event_id` (static ID)

This allows gradual mobile app rollout.
