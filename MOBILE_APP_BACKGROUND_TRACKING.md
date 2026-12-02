# Mobile App - Automatic Background Location Tracking

## 📱 Simplified Student Experience

### What Students Do:
1. ✅ **Check-In Once** - Scan barcode/face at event entrance
2. ✅ **Keep App Open** - App runs in background (or minimized)
3. ✅ **Check-Out Once** - Scan when leaving event

### What Happens Automatically:
- 📍 App sends GPS location every 10 minutes automatically
- 🔍 Server checks if student is within event venue
- ✅ Student marked present if within geofence
- ⚠️ Warning if outside venue boundaries
- 📊 Attendance percentage calculated automatically

**NO MANUAL SCANS REQUIRED DURING EVENT!**

## 🔧 Mobile App Implementation

### 1. Install Required Packages

```bash
# React Native Expo
npx expo install expo-location expo-task-manager expo-background-fetch
```

### 2. Request Location Permissions

```javascript
import * as Location from 'expo-location';
import * as TaskManager from 'expo-task-manager';

// Request permissions when checking in
async function requestLocationPermissions() {
  const { status: foregroundStatus } = await Location.requestForegroundPermissionsAsync();
  
  if (foregroundStatus === 'granted') {
    const { status: backgroundStatus } = await Location.requestBackgroundPermissionsAsync();
    return backgroundStatus === 'granted';
  }
  
  return false;
}
```

### 3. Define Background Task

```javascript
const LOCATION_TASK_NAME = 'background-location-task';

TaskManager.defineTask(LOCATION_TASK_NAME, async ({ data, error }) => {
  if (error) {
    console.error('Background location error:', error);
    return;
  }

  if (data) {
    const { locations } = data;
    const location = locations[0];
    
    // Send location to server
    try {
      await sendLocationUpdate(
        location.coords.latitude,
        location.coords.longitude
      );
    } catch (err) {
      console.error('Failed to send location:', err);
    }
  }
});

async function sendLocationUpdate(latitude, longitude) {
  const response = await fetch(`${API_URL}/presence/auto-update`, {
    method: 'POST',
    headers: {
      'Authorization': `Bearer ${token}`,
      'Content-Type': 'application/json',
    },
    body: JSON.stringify({
      event_id: currentEventId,
      latitude,
      longitude,
    }),
  });

  const data = await response.json();
  
  // If server says stop tracking, stop the task
  if (data.should_stop_tracking) {
    await stopBackgroundLocationTracking();
  }
  
  return data;
}
```

### 4. Start Tracking on Check-In

```javascript
async function handleCheckIn(eventId) {
  // 1. Perform check-in (scan barcode/face)
  const checkInResponse = await checkInToEvent(eventId);
  
  if (checkInResponse.success) {
    // 2. Request location permissions if needed
    const hasPermission = await requestLocationPermissions();
    
    if (hasPermission) {
      // 3. Start background location tracking
      await startBackgroundLocationTracking(eventId);
      
      Alert.alert(
        'Check-In Successful!',
        'Your attendance is being tracked automatically. Keep the app running in the background.',
        [{ text: 'OK' }]
      );
    } else {
      Alert.alert(
        'Location Permission Required',
        'Please enable location services to track your attendance automatically.',
        [{ text: 'OK' }]
      );
    }
  }
}

async function startBackgroundLocationTracking(eventId) {
  // Store current event ID
  await AsyncStorage.setItem('current_event_id', eventId.toString());
  
  // Start background location updates
  await Location.startLocationUpdatesAsync(LOCATION_TASK_NAME, {
    accuracy: Location.Accuracy.Balanced,
    timeInterval: 10 * 60 * 1000, // 10 minutes
    distanceInterval: 0,
    foregroundService: {
      notificationTitle: 'U-EventTrack',
      notificationBody: 'Tracking your attendance at the event',
    },
  });
  
  console.log('Background tracking started');
}
```

### 5. Stop Tracking on Check-Out

```javascript
async function handleCheckOut() {
  // 1. Perform check-out
  await checkOutFromEvent();
  
  // 2. Stop background tracking
  await stopBackgroundLocationTracking();
  
  // 3. Clear stored event ID
  await AsyncStorage.removeItem('current_event_id');
  
  Alert.alert('Check-Out Complete!', 'Have a great day!');
}

async function stopBackgroundLocationTracking() {
  const isTracking = await Location.hasStartedLocationUpdatesAsync(LOCATION_TASK_NAME);
  
  if (isTracking) {
    await Location.stopLocationUpdatesAsync(LOCATION_TASK_NAME);
    console.log('Background tracking stopped');
  }
}
```

### 6. Handle App Restart/Crash

```javascript
// When app starts, check if there's an active event
async function checkActiveEvent() {
  const eventId = await AsyncStorage.getItem('current_event_id');
  
  if (eventId) {
    // Check if still checked in to this event
    const response = await fetch(`${API_URL}/presence/my-status`, {
      headers: { 'Authorization': `Bearer ${token}` },
    });
    
    const data = await response.json();
    
    if (data.has_active_attendance) {
      // Resume tracking if not already running
      const isTracking = await Location.hasStartedLocationUpdatesAsync(LOCATION_TASK_NAME);
      
      if (!isTracking) {
        await startBackgroundLocationTracking(parseInt(eventId));
      }
    } else {
      // No active attendance, clear stored event
      await AsyncStorage.removeItem('current_event_id');
    }
  }
}

// Call this in App.jsx useEffect
useEffect(() => {
  checkActiveEvent();
}, []);
```

### 7. Show Status to User

```javascript
function AttendanceStatusCard({ event }) {
  const [status, setStatus] = useState(null);
  const [isTracking, setIsTracking] = useState(false);

  useEffect(() => {
    // Check tracking status
    Location.hasStartedLocationUpdatesAsync(LOCATION_TASK_NAME)
      .then(setIsTracking);
    
    // Fetch current status
    fetchPresenceStatus();
    
    // Refresh every minute
    const interval = setInterval(fetchPresenceStatus, 60000);
    return () => clearInterval(interval);
  }, []);

  async function fetchPresenceStatus() {
    const response = await fetch(`${API_URL}/presence/my-status`, {
      headers: { 'Authorization': `Bearer ${token}` },
    });
    const data = await response.json();
    setStatus(data.status);
  }

  return (
    <View style={styles.statusCard}>
      <Text style={styles.eventName}>{event.event_name}</Text>
      
      {isTracking && (
        <View style={styles.trackingIndicator}>
          <Icon name="location" color="green" size={16} />
          <Text style={styles.trackingText}>
            📍 Tracking Active - Stay at venue
          </Text>
        </View>
      )}
      
      {status && (
        <View style={styles.statusInfo}>
          <Text>Last Seen: {status.last_seen_at}</Text>
          <Text>Checks: {status.presence_checks_count}</Text>
          <Text>Warnings: {status.warnings_count}</Text>
        </View>
      )}
      
      <Button 
        title="Check Out" 
        onPress={handleCheckOut}
        style={styles.checkOutButton}
      />
    </View>
  );
}
```

### 8. Persistent Notification (Optional)

```javascript
import * as Notifications from 'expo-notifications';

// Show persistent notification while tracking
async function showTrackingNotification() {
  await Notifications.setNotificationHandler({
    handleNotification: async () => ({
      shouldShowAlert: true,
      shouldPlaySound: false,
      shouldSetBadge: false,
    }),
  });

  await Notifications.scheduleNotificationAsync({
    content: {
      title: 'U-EventTrack',
      body: 'Tracking your attendance at the event',
      data: { type: 'tracking' },
      sticky: true,
    },
    trigger: null, // Show immediately
  });
}
```

## 📊 Server-Side Logic

### Automatic Status Determination

```php
// Server automatically determines status based on location
if ($isWithinVenue) {
    $status = 'present';     // Student is at venue ✅
} else {
    $status = 'warning';     // Student is outside venue ⚠️
}

// After 20 minutes outside venue → marked absent
if ($minutesOutsideVenue >= 20) {
    $status = 'absent';      // Student left event ❌
}
```

### Geofence Configuration

```php
// In Event model
public $venue_radius = 100; // meters

// System checks if student GPS is within this radius
// Typical values:
// - Small room: 50 meters
// - Gymnasium: 100 meters  
// - Outdoor field: 200 meters
```

## 🎯 Benefits Over Manual Scanning

### For Students:
- ✅ **Less Work** - Only scan twice (in/out) instead of every 15 min
- ✅ **Automatic** - Just keep app running
- ✅ **Fair** - Based on actual presence, not scan timing
- ✅ **Flexible** - Can move around venue freely

### For Organizers:
- ✅ **Real Data** - Actual location tracking
- ✅ **Less Fraud** - Can't fake GPS without being there
- ✅ **Better Insights** - See attendance patterns
- ✅ **Less Disruption** - No queues for periodic scanning

## ⚠️ Important Notes

### Battery Usage
- Background location uses battery
- Use `Accuracy.Balanced` not `High` to save power
- 10-minute intervals are efficient
- Tracking stops automatically when event ends

### Privacy
- Only tracks during active event attendance
- Stops when student checks out
- Location only used for venue verification
- Not stored long-term (only presence checks)

### Permissions
- **Foreground** - Required for initial check-in
- **Background** - Required for automatic tracking
- Explain to students why it's needed
- Must be granted for tracking to work

### Network Issues
- App queues location updates if offline
- Sends when connection restored
- Student won't be marked absent for network issues
- System allows reasonable time gaps

## 🔍 Testing Checklist

- [ ] Check-in starts tracking
- [ ] Location updates sent every 10 min
- [ ] Within geofence marks present
- [ ] Outside geofence marks warning
- [ ] Check-out stops tracking
- [ ] App restart resumes tracking
- [ ] Background mode works (app minimized)
- [ ] Battery usage acceptable
- [ ] Network failure handling
- [ ] Multiple events handling

---

**Much better than manual scanning!** Students just check in/out, and the system does the rest automatically. 🚀
