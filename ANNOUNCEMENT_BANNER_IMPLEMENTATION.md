# Announcement Banner Implementation

## Overview
Added a live announcement banner to the web frontend dashboard that displays upcoming events and automatically removes events that have ended. The banner features a carousel for multiple events and auto-refreshes every 60 seconds.

## Implementation Date
January 2025

## Changes Made

### 1. Created AnnouncementBanner Component
**File:** `frontend/src/components/AnnouncementBanner.jsx`

**Features:**
- Fetches upcoming events from the backend API (public endpoint)
- Filters events to only show "upcoming" status (excludes ongoing and completed events)
- Auto-refresh every 60 seconds to update event list in real-time
- Carousel functionality for multiple events (auto-advances every 5 seconds)
- Displays only essential event info: name, date, time, and venue
- Gradient animated background design (green to emerald to teal)
- Responsive design with dark mode support
- Loading and error states
- Manual navigation with previous/next arrows
- Dot indicators showing current position in carousel
- Dismissable with close button

**Key Functions:**
- `fetchUpcomingEvents()` - Fetches events from API and filters by "upcoming" status
- `calculateEventStatus()` - Calculates if event is upcoming, ongoing, or completed based on current time
- Automatic cleanup of intervals on component unmount
- Manual navigation controls (previous/next) for carousel

**Styling:**
- Vibrant gradient background (green-500 → emerald-500 → teal-500)
- Animated pulsing gradient overlay effect
- White semi-transparent elements with backdrop blur
- Smooth slide transitions between events
- Hover effects with scale transformation on interactive elements
- Mobile-responsive with proper padding and text truncation
- Dark mode compatible with appropriate gradient adjustments
- Professional megaphone icon in rounded container
- Clean sans-serif typography with good hierarchy
- Shadow effects for depth and modern feel

### 2. Integrated into HomePage (Landing Page)
**File:** `frontend/src/pages/HomePage.jsx`

**Changes:**
- Added import for `AnnouncementBanner` component
- Placed banner right after the navbar and before the hero section
- Banner appears at the top of the landing page for all visitors (both logged-in and public)

## Technical Details

### Event Status Calculation
The banner uses client-side event status calculation:
```javascript
const calculateEventStatus = (event) => {
  const now = new Date();
  const eventDate = new Date(event.event_date);
  const [startHour, startMinute] = event.start_time.split(':').map(Number);
  const [endHour, endMinute] = event.end_time.split(':').map(Number);
  
  const eventStart = new Date(eventDate);
  eventStart.setHours(startHour, startMinute, 0, 0);
  
  const eventEnd = new Date(eventDate);
  eventEnd.setHours(endHour, endMinute, 0, 0);
  
  if (now < eventStart) return 'upcoming';
  if (now >= eventStart && now <= eventEnd) return 'ongoing';
  return 'completed';
};
```

### Auto-Refresh Mechanism
- **Event List Refresh:** Every 60 seconds
- **Carousel Auto-Advance:** Every 5 seconds
- Both intervals are cleared on component unmount to prevent memory leaks

### API Endpoint
- **Endpoint:** `/api/events`
- **Method:** GET
- **Response:** Array of event objects with status field
- **Filtering:** Client-side filtering for "upcoming" status only

## User Experience

### Display Behavior
1. Banner shows on the **landing page (HomePage)** for all visitors - both public and logged-in users
2. Banner only displays when there are upcoming events
3. Automatically hides when no upcoming events exist
4. Events automatically disappear from banner once they start (become ongoing)
5. Events that have ended are never shown

### Visual Design
- Vibrant gradient background that stands out on the page
- White text with high contrast for readability
- Megaphone icon for visual announcement metaphor
- Event emoji (🎉) in badge for friendly appeal
- Smooth animations for carousel transitions
- Previous/Next arrow buttons on sides (for multiple events)
- Dot indicators showing current position and total count
- Close button (X) in top-right to dismiss banner
- No clickable event details - banner is informational only

### Carousel Controls
- **Auto-advance:** Moves to next event every 5 seconds
- **Manual controls:** Previous/Next buttons on sides
- **Indicator dots:** Shows current event position
- **Pause on hover:** Auto-advance pauses when user hovers over banner

## Dark Mode Support
The banner fully supports dark mode:
- Uses theme-aware colors throughout
- Proper contrast ratios in both light and dark themes
- Icon and text colors adapt to theme
- Border and shadow effects adjust for dark backgrounds

## Performance Considerations
- Debounced event status checks
- Efficient re-rendering with proper React keys
- Cleanup of intervals on unmount
- Minimal API calls (60-second refresh interval)

## Testing Checklist
- [ ] Banner displays upcoming events on landing page load
- [ ] Banner is visible to public visitors (not logged in)
- [ ] Banner is visible to logged-in users on the landing page
- [ ] Events automatically disappear after they start
- [ ] Carousel auto-advances every 5 seconds
- [ ] Manual navigation buttons work correctly
- [ ] Event list refreshes every 60 seconds
- [ ] Clicking banner navigates to events page
- [ ] Banner hides when no upcoming events
- [ ] Dark mode styling works correctly
- [ ] Responsive design works on mobile devices
- [ ] Loading state displays during initial fetch
- [ ] Error state displays if API call fails
- [ ] Banner positioning works well with navbar

## Future Enhancements
Potential improvements for the announcement banner:
1. Add animation effects when events are added/removed
2. Include event category/type badges
3. Add countdown timer showing time until event starts
4. Support for pinned/priority announcements
5. Admin control to show/hide specific events from banner
6. Click-through analytics tracking
7. Support for custom announcement messages (non-event)
8. Rich text formatting for event descriptions
9. Image thumbnails for events
10. Sound notification for newly added events

## Related Files
- `frontend/src/components/AnnouncementBanner.jsx` - Main component
- `frontend/src/pages/DashboardPage.jsx` - Integration point
- `frontend/src/api/authApi.js` - API client for fetching events
- `backend/app/Http/Controllers/EventController.php` - Backend event status logic

## Known Issues
None at this time.

## Notes
- The banner uses the same event status calculation logic as the mobile app for consistency
- The 60-second refresh interval balances real-time updates with API load
- The banner is designed to be non-intrusive while still drawing attention to upcoming events
