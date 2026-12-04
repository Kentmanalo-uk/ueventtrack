# Mobile Event Carousel Fix - December 4, 2026

## Problem
When creating a new event in the web app, it doesn't show up in the mobile app's event carousel/list immediately.

## Root Cause
The backend `/events/active` endpoint was only returning:
- Ongoing events (any date)
- Upcoming events that are **TODAY only**

This meant newly created events with future dates wouldn't show up in the mobile app until the actual event date.

## Solution
Modified the `active()` method in `EventController.php` to return **all upcoming and ongoing events** (not just today's).

## Files Modified

### backend/app/Http/Controllers/EventController.php

**Before:**
```php
public function active(): JsonResponse
{
    $this->updateEventStatuses();
    $today = Carbon::today()->toDateString();
    
    $events = Event::where(function ($query) use ($today) {
            // Ongoing events (any date)
            $query->where('status', 'ongoing')
                // OR upcoming events that are TODAY ❌
                ->orWhere(function ($q) use ($today) {
                    $q->where('status', 'upcoming')
                        ->where('event_date', '=', $today);
                });
        })
        ->orderBy('event_date')
        ->orderBy('start_time')
        ->get();

    return response()->json($events);
}
```

**After:**
```php
public function active(): JsonResponse
{
    $this->updateEventStatuses();
    $today = Carbon::today()->toDateString();
    
    // Return all upcoming and ongoing events (not just today's) ✅
    $events = Event::whereIn('status', ['upcoming', 'ongoing'])
        ->where('event_date', '>=', $today)
        ->orderBy('event_date')
        ->orderBy('start_time')
        ->get();

    return response()->json($events);
}
```

## How It Works Now

1. **Create Event** in web app (e.g., event date is next week)
2. **Backend** saves event with `status = 'upcoming'`
3. **Mobile App** calls `/events/active`
4. **Backend** returns all upcoming + ongoing events (future dates included) ✅
5. **Mobile App** displays event in carousel immediately ✅

## Mobile App Screens Affected

### EventsScreen.jsx
- Shows all active events (public view)
- Fetches from `/events/active`
- Now displays all future events ✅

### StudentEventsScreen.jsx
- Shows student's enrolled events
- Fetches from `/student-events`
- Already working correctly (uses different endpoint)

## Frontend Barcode Status

The frontend barcode modal is **already correct**:
- Generates static format: `EVENT-{id}`
- Example: `EVENT-123`
- Compatible with mobile app scanner ✅

**Location:** `frontend/src/components/BarcodeModal.jsx`
```javascript
const barcodeValue = `EVENT-${event.id}`;
```

## Testing Steps

1. **Create a new event** in the web app:
   ```
   Event Name: Test Event
   Date: Tomorrow (or any future date)
   Venue: Main Gymnasium
   ```

2. **Open mobile app**:
   - Navigate to Events screen
   - Pull to refresh
   - Should see the new event in the list ✅

3. **Verify barcode**:
   - In web app, click "View Barcode" button
   - Should show `EVENT-{id}` format
   - Download/print barcode

4. **Test scanning**:
   - Open mobile app
   - Scan barcode
   - Should check in successfully ✅

## Expected Behavior

- ✅ New events appear immediately in mobile app (after refresh)
- ✅ Events are sorted by date (earliest first)
- ✅ Only upcoming and ongoing events shown (not completed/cancelled)
- ✅ Past events are automatically filtered out
- ✅ Barcode format is static `EVENT-{id}` for easy scanning

## Related Files

- `USG_app/src/screens/EventsScreen.jsx` - Public events list
- `USG_app/src/screens/StudentEventsScreen.jsx` - Student's events
- `USG_app/src/utils/checkin.js` - Barcode processing (already fixed)
- `frontend/src/components/BarcodeModal.jsx` - Barcode generator (static format)

## Deployment

1. **Deploy backend changes:**
   ```bash
   cd backend
   git add app/Http/Controllers/EventController.php
   git commit -m "fix: show all upcoming events in mobile app"
   # Deploy to ueventtrack.online
   ```

2. **No mobile app changes needed** - fix is server-side only

3. **Test after deployment:**
   - Create test event
   - Open mobile app
   - Pull to refresh
   - Verify event appears

## Notes

- The `/events/active` endpoint is used by the public Events screen (not authenticated)
- The `/student-events` endpoint is for authenticated students (shows only their enrolled events)
- Event status is automatically updated based on date/time by `updateEventStatuses()` method
- Events are filtered to only show future events (`event_date >= today`)
