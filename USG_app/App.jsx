import React, { useState, useEffect, useRef } from 'react';
import { View, Text, StyleSheet, ScrollView, TouchableOpacity, RefreshControl, ActivityIndicator, Modal, TextInput, KeyboardAvoidingView, Platform, Alert, Image, Switch, Animated } from 'react-native';
import { StatusBar } from 'expo-status-bar';
import { Ionicons, MaterialIcons, MaterialCommunityIcons, Feather } from '@expo/vector-icons';
import { Picker } from '@react-native-picker/picker';
import { LinearGradient } from 'expo-linear-gradient';
import axios from 'axios';
import AsyncStorage from '@react-native-async-storage/async-storage';
import * as Location from 'expo-location';
import * as TaskManager from 'expo-task-manager';
import * as ImagePicker from 'expo-image-picker';
import { createStyles } from './styles';
import EventDetailsModal from './src/components/EventDetailsModal';
import BarcodeScanner from './src/components/BarcodeScanner';
import FaceEnrollment from './src/components/FaceEnrollment';
import { useTheme } from './src/context/ThemeContext';

const API_URL = 'https://ueventtrack.online/api';

// Configure axios timeout
axios.defaults.timeout = 10000; // 10 seconds timeout

// Background location task name
const LOCATION_TASK_NAME = 'background-location-task';

// Define background location task
TaskManager.defineTask(LOCATION_TASK_NAME, async ({ data, error }) => {
  if (error) {
    console.error('Background location error:', error);
    return;
  }

  if (data) {
    const { locations } = data;
    const location = locations[0];
    
    try {
      // Get stored token and event ID
      const token = await AsyncStorage.getItem('token');
      const eventId = await AsyncStorage.getItem('current_event_id');
      
      if (!token || !eventId) {
        console.log('No token or event ID, stopping tracking');
        await Location.stopLocationUpdatesAsync(LOCATION_TASK_NAME);
        return;
      }

      // Send location update to server
      const response = await axios.post(
        `${API_URL}/presence/auto-update`,
        {
          event_id: parseInt(eventId),
          latitude: location.coords.latitude,
          longitude: location.coords.longitude,
        },
        {
          headers: {
            Authorization: `Bearer ${token}`,
          },
        }
      );

      console.log('Location update sent:', response.data);

      // If server says stop tracking, stop the task
      if (response.data.should_stop_tracking) {
        await Location.stopLocationUpdatesAsync(LOCATION_TASK_NAME);
        await AsyncStorage.removeItem('current_event_id');
        console.log('Tracking stopped by server');
      }
    } catch (err) {
      console.error('Failed to send location:', err);
    }
  }
});

// Announcement slides with LOCAL images (mobile-optimized 1080x608)
const ANNOUNCEMENT_SLIDES = [
  {
    id: 1,
    image: require('./assets/announcements/slide1_mobile.png'),
  },
  {
    id: 2,
    image: require('./assets/announcements/slide2_mobile.png'),
  },
  {
    id: 3,
    image: require('./assets/announcements/slide3_mobile.png'),
  },
];

const FALLBACK_ANNOUNCEMENTS = [
  { id: 1, tag: 'Event', text: 'Campus Leadership Summit on April 5, 2026 at the Main Gymnasium. All students are encouraged to attend!' },
  { id: 2, tag: 'Reminder', text: 'Face enrollment is now open. Visit the Face Enrollment page to register your biometric data.' },
  { id: 3, tag: 'Info', text: "Barcode scanners are available at the Registrar's Office. Contact admin for assistance." },
  { id: 4, tag: 'Event', text: 'General Assembly on April 12, 2026. Attendance is mandatory for all enrolled students.' },
  { id: 5, tag: 'Update', text: 'U-EventTrack v2 is live! Enjoy barcode scanning, facial recognition, and mobile app access.' },
];

// Dashboard Tab Component
function DashboardTab({ dashboardData, greeting, attendanceRate, streak, nextEvent, recentCheckins, formatDate, formatTime, styles }) {
  const [carouselIndex, setCarouselIndex] = useState(0);
  const [announcementIndex, setAnnouncementIndex] = useState(0);
  const scrollViewRef = React.useRef(null);
  const announcementScrollRef = React.useRef(null);
  const { width: screenWidth } = require('react-native').Dimensions.get('window');
  const slideWidth = screenWidth - 32; // Match attendance card width (16px margin on each side)
  const announcementCardMargin = 16; // Margin between cards (marginRight on card)
  const announcementCardWidth = screenWidth - 48; // Card width: screen - dashboard padding (40px) + banner margin (16px) - scroll padding (8px) - card margin (16px)
  const announcementSnapWidth = announcementCardWidth + announcementCardMargin; // Total width for snapping (card + margin)

  // Auto-advance announcements carousel
  useEffect(() => {
    if (dashboardData?.upcomingEvents && dashboardData.upcomingEvents.length > 1) {
      const interval = setInterval(() => {
        const nextIndex = (announcementIndex + 1) % dashboardData.upcomingEvents.length;
        setAnnouncementIndex(nextIndex);
        if (announcementScrollRef.current) {
          announcementScrollRef.current.scrollTo({ 
            x: nextIndex * announcementSnapWidth, 
            animated: true 
          });
        }
      }, 5000);
      return () => clearInterval(interval);
    }
  }, [announcementIndex, announcementSnapWidth, dashboardData?.upcomingEvents]);

  // Auto-advance carousel
  useEffect(() => {
    const interval = setInterval(() => {
      const nextIndex = (carouselIndex + 1) % ANNOUNCEMENT_SLIDES.length;
      setCarouselIndex(nextIndex);
      if (scrollViewRef.current) {
        scrollViewRef.current.scrollTo({ 
          x: nextIndex * slideWidth, 
          animated: true 
        });
      }
    }, 5000);
    return () => clearInterval(interval);
  }, [carouselIndex, slideWidth]);

  return (
    <>
      {/* Announcements Banner - Shows upcoming events */}
      {dashboardData?.upcomingEvents && dashboardData.upcomingEvents.length > 0 && (
        <View style={styles.announcementBanner}>
          <View style={styles.announcementHeader}>
            <Ionicons name="megaphone" size={20} color="#10b981" />
            <Text style={styles.announcementHeaderText}>Upcoming Events</Text>
          </View>
          <ScrollView
            ref={announcementScrollRef}
            horizontal
            showsHorizontalScrollIndicator={false}
            pagingEnabled
            snapToInterval={announcementSnapWidth}
            snapToAlignment="start"
            decelerationRate="fast"
            contentContainerStyle={styles.announcementScrollContainer}
            onMomentumScrollEnd={(event) => {
              const index = Math.round(event.nativeEvent.contentOffset.x / announcementSnapWidth);
              setAnnouncementIndex(index);
            }}
          >
            {dashboardData.upcomingEvents.map((event) => (
              <View key={event.id} style={[styles.announcementCard, { width: announcementCardWidth }]}>
                <View style={styles.announcementCardHeader}>
                  <View style={[
                    styles.announcementBadge,
                    { backgroundColor: event.status === 'ongoing' ? '#dcfce7' : '#dbeafe' }
                  ]}>
                    <Text style={[
                      styles.announcementBadgeText,
                      { color: event.status === 'ongoing' ? '#16a34a' : '#2563eb' }
                    ]}>
                      {event.status.toUpperCase()}
                    </Text>
                  </View>
                </View>
                <Text style={styles.announcementTitle} numberOfLines={2}>
                  {event.event_name}
                </Text>
                <View style={styles.announcementDetails}>
                  <View style={styles.announcementDetailRow}>
                    <Ionicons name="calendar-outline" size={16} color="#6b7280" />
                    <Text style={styles.announcementDetailText}>
                      {formatDate(event.event_date)}
                    </Text>
                  </View>
                  <View style={styles.announcementDetailRow}>
                    <Ionicons name="time-outline" size={16} color="#6b7280" />
                    <Text style={styles.announcementDetailText}>
                      {formatTime(event.start_time)}
                    </Text>
                  </View>
                  {event.venue && (
                    <View style={styles.announcementDetailRow}>
                      <Ionicons name="location-outline" size={16} color="#6b7280" />
                      <Text style={styles.announcementDetailText} numberOfLines={1}>
                        {event.venue}
                      </Text>
                    </View>
                  )}
                </View>
              </View>
            ))}
          </ScrollView>
          
          {/* Dots Indicator - Only show if multiple events */}
          {dashboardData.upcomingEvents.length > 1 && (
            <View style={styles.announcementDots}>
              {dashboardData.upcomingEvents.map((_, index) => (
                <View
                  key={index}
                  style={[
                    styles.announcementDot,
                    index === announcementIndex && styles.announcementDotActive,
                  ]}
                />
              ))}
            </View>
          )}
        </View>
      )}

      {/* Stats Grid */}
      <View style={styles.statsContainer}>
        {[
          { label: 'Events Attended', value: dashboardData.attendedEvents, icon: 'calendar', color: '#10b981', bg: '#dcfce7' },
          { label: 'Present', value: dashboardData.totalPresent, icon: 'checkmark-circle', color: '#059669', bg: '#d1fae5' },
          { label: 'Late', value: dashboardData.totalLate, icon: 'time', color: '#f59e0b', bg: '#fef3c7' },
          { label: 'Streak', value: `${streak}`, icon: 'flame', color: '#f97316', bg: '#fed7aa' },
        ].map((stat, index) => (
          <View key={stat.label} style={styles.statCard}>
            <View style={styles.statCardInner}>
              <View style={[styles.statIconBox, { backgroundColor: stat.bg }]}>
                <Ionicons name={stat.icon} size={20} color={stat.color} />
              </View>
              <Text style={styles.statValue}>{stat.value}</Text>
              <Text style={styles.statLabel}>{stat.label}</Text>
            </View>
          </View>
        ))}
      </View>

      {/* Attendance Rate */}
      <View style={styles.attendanceCard}>
        <View style={styles.attendanceCircle}>
          <Text style={styles.attendancePercent}>{attendanceRate}%</Text>
        </View>
        <View style={styles.attendanceInfo}>
          <Text style={styles.attendanceTitle}>Attendance Rate</Text>
          <Text style={styles.attendanceSubtitle}>
            {dashboardData.attendedEvents} of {dashboardData.totalEvents} events
          </Text>
        </View>
      </View>

      {/* Recent Check-ins */}
      <View style={styles.section}>
        <View style={styles.sectionHeaderRow}>
          <Ionicons name="time" size={20} color="#10b981" />
          <Text style={styles.sectionTitle}>Recent Check-ins</Text>
        </View>
        {recentCheckins.length > 0 ? (
          recentCheckins.map((rec, idx) => (
            <View key={rec.id || idx} style={styles.checkinItem}>
              <View style={[
                styles.checkinIconBox,
                { backgroundColor: rec.status === 'present' ? '#dcfce7' : '#fef3c7' }
              ]}>
                <Ionicons 
                  name={rec.status === 'present' ? 'checkmark' : 'time'} 
                  size={16} 
                  color={rec.status === 'present' ? '#16a34a' : '#f59e0b'} 
                />
              </View>
              <View style={styles.checkinInfo}>
                <Text style={styles.checkinEventName}>{rec.event?.event_name}</Text>
                <Text style={styles.checkinTime}>
                  {formatDate(rec.check_in_time)} • {rec.status}
                </Text>
              </View>
            </View>
          ))
        ) : (
          <Text style={styles.emptyText}>No check-ins yet</Text>
        )}
      </View>
    </>
  );
}

// Events Tab Component
function EventsTab({ dashboardData, formatDate, formatTime, onEventPress, styles }) {
  const [events, setEvents] = useState([]);
  const [loading, setLoading] = useState(false);

  useEffect(() => {
    setLoading(true);
    axios.get(`${API_URL}/student-events`)
      .then(res => setEvents(res.data || []))
      .catch(err => console.log('Error:', err.message))
      .finally(() => setLoading(false));
  }, []);

  if (loading && events.length === 0) {
    return (
      <View style={styles.loadingContainer}>
        <ActivityIndicator size="large" color="#10b981" />
        <Text style={styles.loadingText}>Loading events...</Text>
      </View>
    );
  }

  return (
    <View style={styles.section}>
      <View style={styles.sectionHeaderRow}>
        <Ionicons name="calendar" size={20} color="#10b981" />
        <Text style={styles.sectionTitle}>Available Events</Text>
      </View>
      {events.map(e => (
        <TouchableOpacity 
          key={e.id} 
          style={styles.eventCard}
          onPress={() => onEventPress(e)}
          activeOpacity={0.7}
        >
          <View style={[
            styles.statusBadge,
            { backgroundColor: e.status === 'ongoing' ? 'rgba(16, 185, 129, 0.1)' : 
                              e.status === 'completed' ? 'rgba(107, 114, 128, 0.1)' : 
                              'rgba(59, 130, 246, 0.1)' }
          ]}>
            <Text style={[
              styles.statusText,
              { color: e.status === 'ongoing' ? '#10b981' : 
                       e.status === 'completed' ? '#6b7280' : 
                       '#3b82f6' }
            ]}>
              {e.status.toUpperCase()}
            </Text>
          </View>
          <Text style={styles.eventCardName}>{e.event_name}</Text>
          {e.description && (
            <Text style={styles.eventDescription} numberOfLines={2}>
              {e.description}
            </Text>
          )}
          <View style={styles.eventDetailRow}>
            <Ionicons name="calendar-outline" size={16} color="#10b981" />
            {e.status === 'completed' ? (
              <View style={styles.endedDateContainer}>
                <Text style={styles.endedLabel}>Ended</Text>
                <Text style={styles.eventDetailText}>{formatDate(e.event_date)}</Text>
              </View>
            ) : (
              <Text style={styles.eventDetailText}>{formatDate(e.event_date)}</Text>
            )}
          </View>
          {e.venue && (
            <View style={styles.eventDetailRow}>
              <Ionicons name="location-outline" size={16} color="#10b981" />
              <Text style={styles.eventDetailText}>{e.venue}</Text>
            </View>
          )}
          {e.checked_in && (
            <View style={styles.checkedInBadge}>
              <Ionicons name="checkmark-circle" size={16} color="#10b981" />
              <Text style={styles.checkedInText}>Checked In</Text>
            </View>
          )}
          <View style={styles.tapHint}>
            <Text style={styles.tapHintText}>Tap for details</Text>
            <Ionicons name="chevron-forward" size={16} color="#9ca3af" />
          </View>
        </TouchableOpacity>
      ))}
      {events.length === 0 && (
        <Text style={styles.emptyText}>No events available</Text>
      )}
    </View>
  );
}

// Attendance Tab Component
function AttendanceTab({ dashboardData, formatDate, formatTime, styles }) {
  const [tab, setTab] = useState('all');
  const records = dashboardData.attendanceRecords || [];
  const absentEvents = dashboardData.allPastEvents?.filter(e => 
    !records.find(r => r.event_id === e.id)
  ) || [];

  const filtered = tab === 'all' ? records : 
                   tab === 'absent' ? absentEvents :
                   records.filter(r => r.status === tab);

  const counts = {
    all: records.length,
    present: records.filter(r => r.status === 'present').length,
    late: records.filter(r => r.status === 'late').length,
    absent: absentEvents.length,
  };

  return (
    <>
      {/* Tabs */}
      <View style={styles.attendanceTabs}>
        {[
          { key: 'all', label: 'All' },
          { key: 'present', label: 'Present' },
          { key: 'late', label: 'Late' },
          { key: 'absent', label: 'Absent' },
        ].map(t => (
          <TouchableOpacity
            key={t.key}
            style={[
              styles.attendanceTab,
              tab === t.key && (t.key === 'absent' ? styles.attendanceTabActiveRed : styles.attendanceTabActive)
            ]}
            onPress={() => setTab(t.key)}
          >
            <Text style={[
              styles.attendanceTabText,
              tab === t.key && styles.attendanceTabTextActive
            ]}>
              {t.label} ({counts[t.key]})
            </Text>
          </TouchableOpacity>
        ))}
      </View>

      {/* Content */}
      <View style={styles.section}>
        <View style={styles.sectionHeaderRow}>
          <Ionicons name="clipboard" size={20} color="#10b981" />
          <Text style={styles.sectionTitle}>My Attendance</Text>
        </View>
        
        {tab === 'absent' ? (
          absentEvents.length > 0 ? (
            absentEvents.map(e => (
              <View key={e.id} style={styles.absentEventCard}>
                <View style={styles.absentEventInfo}>
                  <Text style={styles.absentEventName}>{e.event_name}</Text>
                  <Text style={styles.absentEventDetails}>
                    {formatDate(e.event_date)} • {formatTime(e.start_time)}–{formatTime(e.end_time)}
                  </Text>
                </View>
                <View style={styles.absentBadge}>
                  <Text style={styles.absentBadgeText}>Absent</Text>
                </View>
              </View>
            ))
          ) : (
            <View style={styles.emptyStateGood}>
              <Ionicons name="checkmark-circle" size={48} color="#10b981" />
              <Text style={styles.emptyStateGoodText}>No absences!</Text>
              <Text style={styles.emptyStateGoodSubtext}>You attended all completed events</Text>
            </View>
          )
        ) : (
          filtered.length > 0 ? (
            filtered.map((rec, idx) => (
              <View key={rec.id || idx} style={styles.attendanceRecordCard}>
                <View style={[
                  styles.attendanceRecordIcon,
                  { backgroundColor: rec.status === 'present' ? '#dcfce7' : '#fef3c7' }
                ]}>
                  <Ionicons 
                    name={rec.status === 'present' ? 'checkmark' : 'time'} 
                    size={20} 
                    color={rec.status === 'present' ? '#16a34a' : '#f59e0b'} 
                  />
                </View>
                <View style={styles.attendanceRecordInfo}>
                  <Text style={styles.attendanceRecordEvent}>{rec.event?.event_name}</Text>
                  <Text style={styles.attendanceRecordDetails}>
                    {formatDate(rec.check_in_time)} • {new Date(rec.check_in_time).toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit' })}
                  </Text>
                  <View style={styles.attendanceRecordMeta}>
                    <View style={[
                      styles.attendanceRecordBadge,
                      { backgroundColor: rec.status === 'present' ? '#dcfce7' : '#fef3c7' }
                    ]}>
                      <Text style={[
                        styles.attendanceRecordBadgeText,
                        { color: rec.status === 'present' ? '#16a34a' : '#f59e0b' }
                      ]}>
                        {rec.status}
                      </Text>
                    </View>
                    <Text style={styles.attendanceRecordMethod}>{rec.verification_method}</Text>
                  </View>
                </View>
              </View>
            ))
          ) : (
            <Text style={styles.emptyText}>No records found</Text>
          )
        )}
      </View>
    </>
  );
}

// Face Verification Tab Component
function FaceVerificationTab({ user, dashboardData, token, onFaceEnrolled, styles }) {
  const student = dashboardData?.student;
  const [showFaceEnrollment, setShowFaceEnrollment] = useState(false);

  const hasFaceData = student?.face_data !== null && student?.face_data !== undefined;

  return (
    <>
      <View style={styles.settingsContent}>
        {/* Face Recognition Section */}
        <View style={styles.section}>
          <View style={styles.sectionHeaderRow}>
            <Ionicons name="scan" size={20} color="#10b981" />
            <Text style={styles.sectionTitle}>Face Recognition</Text>
          </View>
          
          <Text style={styles.sectionDescription}>
            Enroll your face for quick attendance check-in at events using facial recognition technology.
          </Text>
          
          <View style={styles.settingItem}>
            <View style={styles.settingItemLeft}>
              <View style={[styles.settingIconBox, { backgroundColor: hasFaceData ? '#dcfce7' : '#fef3c7' }]}>
                <Ionicons 
                  name={hasFaceData ? "checkmark-circle" : "alert-circle"} 
                  size={20} 
                  color={hasFaceData ? "#16a34a" : "#f59e0b"} 
                />
              </View>
              <View style={styles.settingItemText}>
                <Text style={styles.settingItemTitle}>Face Data Status</Text>
                <Text style={styles.settingItemSubtitle}>
                  {hasFaceData ? 'Enrolled - Ready for recognition' : 'Not enrolled yet'}
                </Text>
              </View>
            </View>
            <TouchableOpacity
              style={[styles.enrollButton, hasFaceData && styles.enrollButtonEnrolled]}
              onPress={() => setShowFaceEnrollment(true)}
            >
              <Ionicons 
                name={hasFaceData ? "refresh" : "camera"} 
                size={18} 
                color="#fff" 
              />
              <Text style={styles.enrollButtonText}>
                {hasFaceData ? 'Re-enroll' : 'Enroll Now'}
              </Text>
            </TouchableOpacity>
          </View>

          {hasFaceData && student?.face_enrolled_at && (
            <View style={styles.enrollmentInfo}>
              <Ionicons name="time-outline" size={16} color="#6b7280" />
              <Text style={styles.enrollmentInfoText}>
                Enrolled on {new Date(student.face_enrolled_at).toLocaleDateString()}
              </Text>
            </View>
          )}
        </View>

        <View style={styles.settingsFooter}>
          <Text style={styles.settingsFooterText}>
            Facial recognition ensures secure and contactless attendance tracking
          </Text>
        </View>
      </View>

      {/* Face Enrollment Modal */}
      <Modal
        visible={showFaceEnrollment}
        animationType="slide"
        onRequestClose={() => setShowFaceEnrollment(false)}
      >
        <FaceEnrollment
          visible={showFaceEnrollment}
          onClose={() => setShowFaceEnrollment(false)}
          token={token}
          studentId={student?.id}
          onSuccess={onFaceEnrolled}
        />
      </Modal>

    </>
  );
}

export default function App() {
  const { colors, isDark, toggleTheme } = useTheme();
  const styles = createStyles(colors);
  
  const [user, setUser] = useState(null);
  const [token, setToken] = useState(null);
  const [showLoginModal, setShowLoginModal] = useState(false);
  const [showRegisterModal, setShowRegisterModal] = useState(false);
  const [dashboardData, setDashboardData] = useState(null);
  const [announcements, setAnnouncements] = useState([]);
  const [events, setEvents] = useState([]);
  const [loading, setLoading] = useState(false);
  const [refreshing, setRefreshing] = useState(false);
  const [annIdx, setAnnIdx] = useState(0);
  const [activeTab, setActiveTab] = useState('dashboard');
  const [selectedEvent, setSelectedEvent] = useState(null);
  const [showEventDetails, setShowEventDetails] = useState(false);
  const [showScanner, setShowScanner] = useState(false);
  
  // Profile management state
  const [showProfileMenu, setShowProfileMenu] = useState(false);
  const [showEditProfile, setShowEditProfile] = useState(false);
  const [showChangePassword, setShowChangePassword] = useState(false);
  const [showImagePicker, setShowImagePicker] = useState(false);
  const [showSettings, setShowSettings] = useState(false);
  const [isSubmitting, setIsSubmitting] = useState(false);
  const [message, setMessage] = useState({ type: '', text: '' });
  
  // Animation for dropdown
  const dropdownAnimation = useRef(new Animated.Value(0)).current;
  
  // Profile edit form state
  const [profileForm, setProfileForm] = useState({
    name: '',
    email: '',
  });
  
  // Password form state
  const [passwordForm, setPasswordForm] = useState({
    current_password: '',
    password: '',
    password_confirmation: '',
  });
  
  // Landing page login state
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [showPassword, setShowPassword] = useState(false);

  // Animate dropdown menu
  useEffect(() => {
    Animated.timing(dropdownAnimation, {
      toValue: showProfileMenu ? 1 : 0,
      duration: 200,
      useNativeDriver: true,
    }).start();
  }, [showProfileMenu]);

  // Calculate correct event status based on current date/time
  const calculateEventStatus = (event) => {
    if (event.status === 'cancelled') {
      return 'cancelled';
    }

    try {
      const now = new Date();
      
      // Parse event date - handle both formats
      let eventDate;
      if (event.event_date) {
        eventDate = new Date(event.event_date);
      } else {
        return event.status; // Keep original status if no date
      }
      
      // Get date parts only (ignore time)
      const today = new Date(now.getFullYear(), now.getMonth(), now.getDate());
      const eventDay = new Date(eventDate.getFullYear(), eventDate.getMonth(), eventDate.getDate());
      
      // Compare dates
      if (eventDay < today) {
        return 'completed'; // Event was before today
      } else if (eventDay > today) {
        return 'upcoming'; // Event is in the future
      }
      
      // Event is today - check time if available
      if (!event.start_time || !event.end_time) {
        // If no time info, default to ongoing for today's events
        return 'ongoing';
      }
      
      const currentTime = now.toTimeString().split(' ')[0]; // HH:MM:SS
      const startTime = event.start_time;
      const endTime = event.end_time;
      
      if (currentTime < startTime) {
        return 'upcoming'; // Before start time
      } else if (currentTime >= startTime && currentTime <= endTime) {
        return 'ongoing'; // During event
      } else {
        return 'completed'; // After end time
      }
    } catch (error) {
      console.log('Error calculating event status:', error);
      return event.status; // Keep original status if error
    }
  };

  // Update event statuses for a list of events
  const updateEventStatuses = (events) => {
    return events.map(event => ({
      ...event,
      status: calculateEventStatus(event)
    }));
  };

  const fetchPublicData = async () => {
    try {
      // Add timeout to prevent hanging
      const timeout = new Promise((_, reject) => 
        setTimeout(() => reject(new Error('Request timeout')), 10000)
      );
      
      const fetchData = Promise.all([
        axios.get(`${API_URL}/announcements/public`),
        axios.get(`${API_URL}/events/active`)
      ]);
      
      const [announcementsRes, eventsRes] = await Promise.race([fetchData, timeout]);
      
      // Use API announcements if available, otherwise use fallback
      if (announcementsRes.data && announcementsRes.data.length > 0) {
        setAnnouncements(announcementsRes.data);
      } else {
        setAnnouncements(FALLBACK_ANNOUNCEMENTS);
      }
      
      // Update event statuses based on current time
      const eventsWithUpdatedStatus = updateEventStatuses(eventsRes.data || []);
      console.log('Events with updated status:', eventsWithUpdatedStatus.map(e => ({
        name: e.event_name,
        date: e.event_date,
        start: e.start_time,
        end: e.end_time,
        originalStatus: eventsRes.data?.find(ev => ev.id === e.id)?.status,
        calculatedStatus: e.status
      })));
      setEvents(eventsWithUpdatedStatus);
    } catch (error) {
      console.log('Error fetching public data:', error.message);
      // Use fallback if API call fails
      setAnnouncements(FALLBACK_ANNOUNCEMENTS);
      setEvents([]);
    } finally {
      setLoading(false);
      setRefreshing(false);
    }
  };

  const fetchDashboard = async () => {
    if (!token) return;
    try {
      console.log('Fetching dashboard...');
      const response = await axios.get(`${API_URL}/student-dashboard`, {
        headers: {
          Authorization: `Bearer ${token}`
        }
      });
      console.log('Dashboard response:', response.data);
      
      // Update event statuses in dashboard data
      const updatedDashboardData = {
        ...response.data,
        upcomingEvents: response.data.upcomingEvents ? updateEventStatuses(response.data.upcomingEvents) : [],
        recentAttendance: response.data.recentAttendance ? response.data.recentAttendance.map(attendance => ({
          ...attendance,
          event: attendance.event ? {
            ...attendance.event,
            status: calculateEventStatus(attendance.event)
          } : attendance.event
        })) : []
      };
      
      setDashboardData(updatedDashboardData);
    } catch (error) {
      console.log('Error fetching dashboard:', error);
      console.log('Dashboard error response:', error.response?.data);
      
      // Don't crash the app - show error to user instead
      Alert.alert(
        'Dashboard Error',
        'Failed to load dashboard: ' + (error.response?.data?.message || error.message),
        [
          {
            text: 'Logout',
            onPress: () => {
              setToken(null);
              setUser(null);
              setDashboardData(null);
            }
          },
          {
            text: 'Retry',
            onPress: () => fetchDashboard()
          }
        ]
      );
    } finally {
      setRefreshing(false);
    }
  };

  useEffect(() => {
    setLoading(true);
    fetchPublicData();
  }, []);

  useEffect(() => {
    if (announcements.length <= 1) return;
    const interval = setInterval(() => {
      setAnnIdx(i => (i + 1) % announcements.length);
    }, 5000);
    return () => clearInterval(interval);
  }, [announcements]);

  useEffect(() => {
    if (user && token) {
      fetchDashboard();
    }
  }, [user, token]);

  // Auto-update event statuses every minute
  useEffect(() => {
    const interval = setInterval(() => {
      // Update events list
      if (events.length > 0) {
        setEvents(prevEvents => updateEventStatuses(prevEvents));
      }
      
      // Update dashboard data
      if (dashboardData?.upcomingEvents) {
        setDashboardData(prevData => ({
          ...prevData,
          upcomingEvents: updateEventStatuses(prevData.upcomingEvents || []),
          recentAttendance: (prevData.recentAttendance || []).map(attendance => ({
            ...attendance,
            event: attendance.event ? {
              ...attendance.event,
              status: calculateEventStatus(attendance.event)
            } : attendance.event
          }))
        }));
      }
    }, 60000); // Update every minute

    return () => clearInterval(interval);
  }, [events, dashboardData]);

  const handleLogin = async (email, password) => {
    try {
      console.log('Attempting login with:', email);
      console.log('API URL:', `${API_URL}/mobile/login`);
      
      const response = await axios.post(`${API_URL}/mobile/login`, {
        email: email.trim(),
        password: password,
      });

      console.log('Login response:', response.data);

      if (response.data.user && response.data.token) {
        setToken(response.data.token);
        setUser(response.data.user);
        axios.defaults.headers.common['Authorization'] = `Bearer ${response.data.token}`;
        return { success: true, user: response.data.user };
      } else {
        console.log('Login response missing user or token');
        return { success: false, message: 'Invalid response from server' };
      }
    } catch (error) {
      console.log('Login error:', error);
      console.log('Error response:', error.response?.data);
      console.log('Error status:', error.response?.status);
      console.log('Error message:', error.message);
      
      let errorMessage = 'Login failed';
      
      if (error.code === 'ECONNABORTED' || error.message.includes('timeout')) {
        errorMessage = 'Connection timeout. Please check if the backend server is running.';
      } else if (error.code === 'ERR_NETWORK' || error.message.includes('Network Error')) {
        errorMessage = 'Network error. Please check your connection and ensure the backend server is running at ' + API_URL;
      } else if (error.response?.status === 401) {
        errorMessage = 'Invalid email or password';
      } else if (error.response?.status === 403) {
        errorMessage = error.response?.data?.message || 'Account is archived';
      } else if (error.response?.data?.message) {
        errorMessage = error.response.data.message;
      }
      
      return {
        success: false,
        message: errorMessage,
      };
    }
  };

  const handleLogout = async () => {
    Alert.alert(
      'Logout',
      'Are you sure you want to logout?',
      [
        {
          text: 'Cancel',
          style: 'cancel',
        },
        {
          text: 'Logout',
          style: 'destructive',
          onPress: async () => {
            // Stop background tracking before logout
            await stopBackgroundLocationTracking();
            
            setToken(null);
            setUser(null);
            setDashboardData(null);
            delete axios.defaults.headers.common['Authorization'];
            Alert.alert('Success', 'You have been logged out successfully');
          },
        },
      ],
      { cancelable: true }
    );
  };

  // Profile Management Functions
  const handleUpdateProfile = async () => {
    if (!profileForm.name || !profileForm.email) {
      setMessage({ type: 'error', text: 'Name and email are required.' });
      return;
    }

    setIsSubmitting(true);
    setMessage({ type: '', text: '' });

    try {
      const response = await fetch(`${API_URL}/student-profile`, {
        method: 'PUT',
        headers: {
          'Content-Type': 'application/json',
          Authorization: `Bearer ${token}`,
        },
        body: JSON.stringify(profileForm),
      });

      const data = await response.json();

      if (response.ok) {
        setMessage({ type: 'success', text: 'Profile updated successfully!' });
        setUser(data.user);
        await fetchDashboard();
        setTimeout(() => {
          setShowEditProfile(false);
          setShowProfileMenu(false);
          setMessage({ type: '', text: '' });
        }, 1500);
      } else {
        setMessage({ type: 'error', text: data.message || 'Failed to update profile.' });
      }
    } catch (error) {
      setMessage({ type: 'error', text: 'Network error. Please try again.' });
    } finally {
      setIsSubmitting(false);
    }
  };

  const handleChangePassword = async () => {
    if (!passwordForm.current_password || !passwordForm.password || !passwordForm.password_confirmation) {
      setMessage({ type: 'error', text: 'All fields are required.' });
      return;
    }

    if (passwordForm.password !== passwordForm.password_confirmation) {
      setMessage({ type: 'error', text: 'New passwords do not match.' });
      return;
    }

    if (passwordForm.password.length < 6) {
      setMessage({ type: 'error', text: 'Password must be at least 6 characters.' });
      return;
    }

    setIsSubmitting(true);
    setMessage({ type: '', text: '' });

    try {
      const response = await fetch(`${API_URL}/student-password`, {
        method: 'PUT',
        headers: {
          'Content-Type': 'application/json',
          Authorization: `Bearer ${token}`,
        },
        body: JSON.stringify(passwordForm),
      });

      const data = await response.json();

      if (response.ok) {
        setMessage({ type: 'success', text: 'Password changed successfully!' });
        setPasswordForm({ current_password: '', password: '', password_confirmation: '' });
        setTimeout(() => {
          setShowChangePassword(false);
          setShowProfileMenu(false);
          setMessage({ type: '', text: '' });
        }, 1500);
      } else {
        setMessage({ type: 'error', text: data.message || 'Failed to change password.' });
      }
    } catch (error) {
      setMessage({ type: 'error', text: 'Network error. Please try again.' });
    } finally {
      setIsSubmitting(false);
    }
  };

  const handleUploadImage = async (uri) => {
    setIsSubmitting(true);
    setMessage({ type: '', text: '' });

    try {
      console.log('Uploading image from URI:', uri);
      
      const formData = new FormData();
      formData.append('profile_image', {
        uri,
        type: 'image/jpeg',
        name: 'profile.jpg',
      });

      console.log('Sending to:', `${API_URL}/student-profile-image`);
      
      const response = await fetch(`${API_URL}/student-profile-image`, {
        method: 'POST',
        headers: {
          Authorization: `Bearer ${token}`,
          // Don't set Content-Type - let fetch set it with boundary
        },
        body: formData,
      });

      console.log('Response status:', response.status);
      const data = await response.json();
      console.log('Response data:', data);

      if (response.ok) {
        setMessage({ type: 'success', text: 'Profile picture updated!' });
        await fetchDashboard();
        setTimeout(() => {
          setShowImagePicker(false);
          setShowProfileMenu(false);
          setMessage({ type: '', text: '' });
        }, 1500);
      } else {
        setMessage({ type: 'error', text: data.message || 'Failed to upload image.' });
      }
    } catch (error) {
      console.log('Upload error:', error);
      setMessage({ type: 'error', text: 'Network error. Please try again.' });
    } finally {
      setIsSubmitting(false);
    }
  };

  const pickImage = async () => {
    const { status } = await ImagePicker.requestMediaLibraryPermissionsAsync();
    
    if (status !== 'granted') {
      setMessage({ type: 'error', text: 'Permission to access photos is required!' });
      return;
    }

    const result = await ImagePicker.launchImageLibraryAsync({
      mediaTypes: ImagePicker.MediaTypeOptions.Images,
      allowsEditing: true,
      aspect: [1, 1],
      quality: 0.8,
    });

    if (!result.canceled) {
      handleUploadImage(result.assets[0].uri);
    }
  };

  const takePhoto = async () => {
    const { status } = await ImagePicker.requestCameraPermissionsAsync();
    
    if (status !== 'granted') {
      setMessage({ type: 'error', text: 'Permission to access camera is required!' });
      return;
    }

    const result = await ImagePicker.launchCameraAsync({
      allowsEditing: true,
      aspect: [1, 1],
      quality: 0.8,
    });

    if (!result.canceled) {
      handleUploadImage(result.assets[0].uri);
    }
  };

  const handleQuickLogin = async () => {
    if (!email || !password) {
      Alert.alert('Error', 'Please enter both email and password');
      return;
    }

    setLoading(true);
    const result = await handleLogin(email, password);
    setLoading(false);

    if (result.success) {
      setEmail('');
      setPassword('');
    } else {
      Alert.alert('Login Failed', result.message);
    }
  };

  const onRefresh = async () => {
    setRefreshing(true);
    if (user && token) {
      await fetchDashboard();
    } else {
      await fetchPublicData();
    }
  };

  const getTagColor = (tag) => {
    const colors = {
      Event: { bg: 'rgba(16, 185, 129, 0.2)', text: '#10b981' },
      Reminder: { bg: 'rgba(245, 158, 11, 0.2)', text: '#f59e0b' },
      Info: { bg: 'rgba(59, 130, 246, 0.2)', text: '#3b82f6' },
      Update: { bg: 'rgba(16, 185, 129, 0.2)', text: '#10b981' },
      Alert: { bg: 'rgba(239, 68, 68, 0.2)', text: '#ef4444' },
    };
    return colors[tag] || { bg: 'rgba(107, 114, 128, 0.2)', text: '#6b7280' };
  };

  const formatDate = (dateString) => {
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', {
      month: 'short',
      day: 'numeric',
      year: 'numeric',
    });
  };

  const formatTime = (timeString) => {
    if (!timeString) return '';
    // Handle both "HH:MM:SS" and "HH:MM" formats
    const [hours, minutes] = timeString.split(':');
    const hour = parseInt(hours);
    const ampm = hour >= 12 ? 'PM' : 'AM';
    const displayHour = hour % 12 || 12;
    return `${displayHour}:${minutes} ${ampm}`;
  };

  const handleEventPress = (event) => {
    setSelectedEvent(event);
    setShowEventDetails(true);
  };

  const handleBarcodeScan = async (barcode) => {
    try {
      // Check if user is logged in
      if (!token) {
        Alert.alert('Error', 'Please login first to check in to events');
        return;
      }

      let eventId = null;
      let studentIdentifier = null;

      // Check if it's an event barcode (EVENT-{event_id})
      if (barcode.startsWith('EVENT-')) {
        eventId = parseInt(barcode.replace('EVENT-', ''));
        studentIdentifier = dashboardData?.student?.student_id;
      }
      // Check if it's a student barcode (MBC2023-{student_id})
      else if (barcode.startsWith('MBC2023-')) {
        // For student barcode, we need to know which event to check in to
        // We'll use the next upcoming event or let user select
        const upcomingEvents = dashboardData?.upcomingEvents || [];
        
        if (upcomingEvents.length === 0) {
          Alert.alert('No Events', 'There are no upcoming events to check in to.');
          return;
        }
        
        // If there's only one upcoming event, use it
        if (upcomingEvents.length === 1) {
          eventId = upcomingEvents[0].id;
          studentIdentifier = barcode; // Use the scanned barcode as identifier
        } else {
          // Multiple events - show selection
          Alert.alert(
            'Select Event',
            'Multiple events available. Which event are you checking in to?',
            upcomingEvents.map(event => ({
              text: event.event_name,
              onPress: () => {
                performCheckin(event.id, barcode);
              }
            })).concat([{ text: 'Cancel', style: 'cancel' }])
          );
          return;
        }
      }
      // Try parsing as just event ID number
      else {
        const parsedId = parseInt(barcode);
        if (!isNaN(parsedId)) {
          eventId = parsedId;
          studentIdentifier = dashboardData?.student?.student_id;
        } else {
          Alert.alert('Invalid Barcode', 'This barcode format is not recognized.');
          return;
        }
      }

      if (!eventId || isNaN(eventId)) {
        Alert.alert('Invalid Barcode', 'Could not determine event from barcode.');
        return;
      }

      await performCheckin(eventId, studentIdentifier);
    } catch (error) {
      console.log('Check-in error:', error);
      const message = error.response?.data?.message || 'Failed to check in. Please try again.';
      Alert.alert('Check-in Failed', message);
    }
  };

  const performCheckin = async (eventId, studentIdentifier) => {
    try {
      // Get current location
      let currentLocation = null;
      try {
        const { status } = await Location.requestForegroundPermissionsAsync();
        if (status === 'granted') {
          const location = await Location.getCurrentPositionAsync({
            accuracy: Location.Accuracy.High,
          });
          currentLocation = {
            latitude: location.coords.latitude,
            longitude: location.coords.longitude,
          };
        }
      } catch (locError) {
        console.log('Location error:', locError);
        // Continue without location if it fails
      }

      // Call the check-in API with location
      const response = await axios.post(
        `${API_URL}/checkin`,
        {
          student_identifier: studentIdentifier,
          event_id: eventId,
          verification_method: 'barcode',
          location_lat: currentLocation?.latitude || null,
          location_lng: currentLocation?.longitude || null,
        },
        {
          headers: {
            Authorization: `Bearer ${token}`,
          },
        }
      );

      if (response.data.attendance) {
        const status = response.data.status === 'late' ? '(Late)' : '';
        const locationVerified = response.data.attendance.location_verified;
        
        // Start background location tracking
        await startBackgroundLocationTracking(eventId);
        
        Alert.alert(
          'Check-in Successful!',
          `You have been checked in ${status}\n\n${locationVerified ? '✓ Location verified - You are at the venue' : '⚠️ Location could not be verified'}\n\n📍 Automatic attendance tracking is now active. Keep the app running in the background.`,
          [
            {
              text: 'OK',
              onPress: () => {
                // Refresh dashboard data
                fetchDashboard();
              },
            },
          ]
        );
      } else {
        Alert.alert('Error', response.data.message || 'Check-in failed');
      }
    } catch (error) {
      console.log('Check-in error:', error);
      console.log('Error response:', error.response?.data);
      
      // Handle specific error types
      if (error.response?.data?.error === 'EVENT_NOT_FOUND') {
        Alert.alert(
          'Event Not Found', 
          `The scanned event (ID: ${error.response.data.event_id_scanned}) does not exist.\n\nPlease scan a valid barcode from the event organizer.`
        );
      } else if (error.response?.data?.error === 'ALREADY_CHECKED_IN') {
        Alert.alert(
          'Already Checked In',
          error.response.data.message
        );
      } else if (error.response?.data?.error === 'STUDENT_NOT_FOUND') {
        Alert.alert(
          'Student Not Found',
          'Your student record was not found. Please contact the administrator.'
        );
      } else if (error.response?.data?.error === 'LOCATION_VERIFICATION_FAILED') {
        const details = error.response.data.details;
        Alert.alert(
          'Location Verification Failed',
          `You must be at the event venue to check in.\n\n📍 You are ${details.distance_from_venue}m away from ${details.venue_name}\n✓ Required: Within ${details.venue_radius}m\n\nPlease go to the venue and try again.`
        );
      } else if (error.response?.data?.error === 'LOCATION_REQUIRED') {
        Alert.alert(
          'Location Required',
          'This event requires GPS location verification.\n\nPlease:\n1. Enable GPS/Location services\n2. Grant location permission to the app\n3. Be at the event venue\n4. Try scanning again'
        );
      } else {
        const message = error.response?.data?.message || 'Failed to check in. Please try again.';
        Alert.alert('Check-in Failed', message);
      }
    }
  };

  // Start background location tracking
  const startBackgroundLocationTracking = async (eventId) => {
    try {
      // Request location permissions
      const { status: foregroundStatus } = await Location.requestForegroundPermissionsAsync();
      
      if (foregroundStatus !== 'granted') {
        Alert.alert(
          'Location Permission Required',
          'Please enable location services to track your attendance automatically.'
        );
        return;
      }

      const { status: backgroundStatus } = await Location.requestBackgroundPermissionsAsync();
      
      if (backgroundStatus !== 'granted') {
        Alert.alert(
          'Background Location Required',
          'For automatic attendance tracking, please enable "Allow all the time" in location settings.'
        );
        return;
      }

      // Store current event ID
      await AsyncStorage.setItem('current_event_id', eventId.toString());
      
      // Check if already tracking
      const isTracking = await Location.hasStartedLocationUpdatesAsync(LOCATION_TASK_NAME);
      if (isTracking) {
        console.log('Already tracking location');
        return;
      }

      // Start background location updates
      await Location.startLocationUpdatesAsync(LOCATION_TASK_NAME, {
        accuracy: Location.Accuracy.Balanced,
        timeInterval: 10 * 60 * 1000, // 10 minutes
        distanceInterval: 0,
        showsBackgroundLocationIndicator: true,
        foregroundService: {
          notificationTitle: 'U-EventTrack',
          notificationBody: '📍 Tracking your attendance at the event',
          notificationColor: '#10b981',
        },
      });
      
      console.log('Background tracking started for event:', eventId);
    } catch (error) {
      console.error('Failed to start tracking:', error);
    }
  };

  // Stop background location tracking
  const stopBackgroundLocationTracking = async () => {
    try {
      const isTracking = await Location.hasStartedLocationUpdatesAsync(LOCATION_TASK_NAME);
      
      if (isTracking) {
        await Location.stopLocationUpdatesAsync(LOCATION_TASK_NAME);
        await AsyncStorage.removeItem('current_event_id');
        console.log('Background tracking stopped');
      }
    } catch (error) {
      console.error('Failed to stop tracking:', error);
    }
  };

  // Check for active tracking on app start
  useEffect(() => {
    const checkActiveTracking = async () => {
      try {
        const eventId = await AsyncStorage.getItem('current_event_id');
        
        if (eventId && token) {
          // Check if still checked in to this event
          const response = await axios.get(`${API_URL}/presence/my-status`, {
            headers: { Authorization: `Bearer ${token}` },
          });
          
          if (response.data.has_active_attendance) {
            // Resume tracking if not already running
            const isTracking = await Location.hasStartedLocationUpdatesAsync(LOCATION_TASK_NAME);
            
            if (!isTracking) {
              console.log('Resuming background tracking');
              await startBackgroundLocationTracking(parseInt(eventId));
            }
          } else {
            // No active attendance, clear stored event
            await AsyncStorage.removeItem('current_event_id');
            await stopBackgroundLocationTracking();
          }
        }
      } catch (error) {
        console.error('Error checking active tracking:', error);
      }
    };

    if (token) {
      checkActiveTracking();
    }
  }, [token]);

  const current = announcements.length > 0 && announcements[annIdx] 
    ? announcements[annIdx] 
    : FALLBACK_ANNOUNCEMENTS[0];
  const tagColor = getTagColor(current.tag);

  // If logged in, show dashboard with tabs
  if (user && dashboardData) {
    // Safely access dashboard data with defaults
    const student = dashboardData.student || {};
    const totalEvents = dashboardData.totalEvents || 0;
    const attendedEvents = dashboardData.attendedEvents || 0;
    
    const today = new Date().toLocaleDateString('en-US', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });
    const hour = new Date().getHours();
    const greeting = hour < 12 ? 'Good morning' : hour < 17 ? 'Good afternoon' : 'Good evening';
    const attendanceRate = totalEvents > 0 ? Math.round((attendedEvents / totalEvents) * 100) : 0;
    const streak = dashboardData.streak || 0;
    const nextEvent = dashboardData.nextEvent || null;

    const recentCheckins = (dashboardData.attendanceRecords || [])
      .sort((a, b) => new Date(b.check_in_time) - new Date(a.check_in_time))
      .slice(0, 5);

    return (
      <LinearGradient
        colors={['#D7F5DC', '#E8F5E9', '#F0FDF4']}
        start={{ x: 0, y: 0 }}
        end={{ x: 1, y: 1 }}
        style={styles.container}
      >
        <StatusBar 
          style={isDark ? "light" : "dark"} 
          backgroundColor="transparent"
          translucent={false}
        />
        
        {/* Dashboard Header */}
        <LinearGradient
          colors={['#10b981', '#34d399', '#6ee7b7']}
          start={{ x: 0, y: 0 }}
          end={{ x: 1, y: 0 }}
          style={styles.dashboardHeader}
        >
          <View style={styles.headerRow}>
            <View style={styles.profileSection}>
              <TouchableOpacity onPress={() => setShowProfileMenu(!showProfileMenu)}>
                {student?.profile_image ? (
                  <Image 
                    source={{ uri: `${API_URL.replace('/api', '')}/storage/${student.profile_image}` }}
                    style={styles.profileInitials}
                  />
                ) : (
                  <View style={styles.profileInitials}>
                    <Text style={styles.profileInitialsText}>
                      {student?.first_name?.charAt(0) || user?.name?.charAt(0) || 'U'}{student?.last_name?.charAt(0) || user?.name?.split(' ')[1]?.charAt(0) || 'S'}
                    </Text>
                  </View>
                )}
              </TouchableOpacity>
              <View style={styles.headerTextContainer}>
                <Text style={[styles.dashboardGreeting, { color: '#ffffff' }]}>{greeting}, {student?.first_name || user?.name?.split(' ')[0] || 'Student'}!</Text>
                <Text style={[styles.dashboardDate, { color: '#f0fdf4' }]}>{today}</Text>
              </View>
            </View>
            <TouchableOpacity 
              style={styles.profileMenuButton}
              onPress={() => setShowProfileMenu(!showProfileMenu)}
            >
              <Ionicons name="ellipsis-vertical" size={24} color="#ffffff" />
            </TouchableOpacity>
          </View>
        </LinearGradient>

        {/* Profile Dropdown Menu - Closes when tapping outside */}
        {showProfileMenu && (
          <>
            <TouchableOpacity 
              style={styles.dropdownBackdrop}
              activeOpacity={1}
              onPress={() => setShowProfileMenu(false)}
            />
            <Animated.View 
              style={[
                styles.profileDropdown,
                {
                  opacity: dropdownAnimation,
                  transform: [{
                    scale: dropdownAnimation.interpolate({
                      inputRange: [0, 1],
                      outputRange: [0.95, 1],
                    }),
                  }, {
                    translateY: dropdownAnimation.interpolate({
                      inputRange: [0, 1],
                      outputRange: [-10, 0],
                    }),
                  }],
                },
              ]}
            >
              <TouchableOpacity 
                style={styles.dropdownItem}
                onPress={() => {
                  setShowProfileMenu(false);
                  setShowSettings(true);
                }}
              >
                <Ionicons name="settings-outline" size={20} color="#10b981" />
                <Text style={styles.dropdownItemText}>Settings</Text>
              </TouchableOpacity>

              <View style={styles.dropdownDivider} />

              <TouchableOpacity 
                style={styles.dropdownItem}
                onPress={() => {
                  setShowProfileMenu(false);
                  handleLogout();
                }}
              >
                <Ionicons name="log-out-outline" size={20} color="#dc2626" />
                <Text style={[styles.dropdownItemText, { color: '#dc2626' }]}>Logout</Text>
              </TouchableOpacity>
            </Animated.View>
          </>
        )}

        {/* Tab Content */}
        <ScrollView 
          style={styles.dashboardContent}
          refreshControl={
            <RefreshControl refreshing={refreshing} onRefresh={onRefresh} colors={['#10b981']} />
          }
        >
          {activeTab === 'dashboard' && <DashboardTab dashboardData={dashboardData} greeting={greeting} attendanceRate={attendanceRate} streak={streak} nextEvent={nextEvent} recentCheckins={recentCheckins} formatDate={formatDate} formatTime={formatTime} styles={styles} />}
          {activeTab === 'events' && <EventsTab dashboardData={dashboardData} formatDate={formatDate} formatTime={formatTime} onEventPress={handleEventPress} styles={styles} />}
          {activeTab === 'attendance' && <AttendanceTab dashboardData={dashboardData} formatDate={formatDate} formatTime={formatTime} styles={styles} />}
          {activeTab === 'face' && <FaceVerificationTab user={user} dashboardData={dashboardData} token={token} onFaceEnrolled={fetchDashboard} styles={styles} />}
        </ScrollView>

        {/* Bottom Tab Navigation */}
        <View style={styles.bottomTabs}>
          <TouchableOpacity 
            style={[styles.tab, activeTab === 'dashboard' && styles.tabActive]}
            onPress={() => setActiveTab('dashboard')}
          >
            <Ionicons name={activeTab === 'dashboard' ? 'home' : 'home-outline'} size={24} color={activeTab === 'dashboard' ? '#10b981' : '#6b7280'} />
            <Text style={[styles.tabText, activeTab === 'dashboard' && styles.tabTextActive]}>Dashboard</Text>
          </TouchableOpacity>
          
          <TouchableOpacity 
            style={[styles.tab, activeTab === 'events' && styles.tabActive]}
            onPress={() => setActiveTab('events')}
          >
            <Ionicons name={activeTab === 'events' ? 'calendar' : 'calendar-outline'} size={24} color={activeTab === 'events' ? '#10b981' : '#6b7280'} />
            <Text style={[styles.tabText, activeTab === 'events' && styles.tabTextActive]}>Events</Text>
          </TouchableOpacity>
          
          {/* Scanner Button (Middle) */}
          <View style={styles.scannerButtonContainer}>
            <View style={styles.scannerButtonOuter}>
              <TouchableOpacity 
                style={styles.scannerButton}
                onPress={() => setShowScanner(true)}
                activeOpacity={0.8}
              >
                <Ionicons name="qr-code" size={32} color="#fff" />
              </TouchableOpacity>
            </View>
            <Text style={styles.scannerButtonText}>Scan</Text>
          </View>
          
          <TouchableOpacity 
            style={[styles.tab, activeTab === 'attendance' && styles.tabActive]}
            onPress={() => setActiveTab('attendance')}
          >
            <Ionicons name={activeTab === 'attendance' ? 'clipboard' : 'clipboard-outline'} size={24} color={activeTab === 'attendance' ? '#10b981' : '#6b7280'} />
            <Text style={[styles.tabText, activeTab === 'attendance' && styles.tabTextActive]}>Attendance</Text>
          </TouchableOpacity>
          
          <TouchableOpacity 
            style={[styles.tab, activeTab === 'face' && styles.tabActive]}
            onPress={() => setActiveTab('face')}
          >
            <Ionicons name={activeTab === 'face' ? 'scan' : 'scan-outline'} size={24} color={activeTab === 'face' ? '#10b981' : '#6b7280'} />
            <Text style={[styles.tabText, activeTab === 'face' && styles.tabTextActive]}>Face Scan</Text>
          </TouchableOpacity>
        </View>

        {/* Event Details Modal */}
        <EventDetailsModal
          visible={showEventDetails}
          event={selectedEvent}
          onClose={() => {
            setShowEventDetails(false);
            setSelectedEvent(null);
          }}
          formatDate={formatDate}
          formatTime={formatTime}
        />

        {/* Barcode Scanner Modal */}
        <BarcodeScanner
          visible={showScanner}
          onClose={() => setShowScanner(false)}
          onScan={handleBarcodeScan}
          token={token}
        />

        {/* Edit Profile Modal */}
        <Modal
          visible={showEditProfile}
          animationType="slide"
          transparent={true}
          onRequestClose={() => setShowEditProfile(false)}
        >
          <View style={styles.modalOverlay}>
            <View style={styles.modalContent}>
              <View style={styles.modalHeader}>
                <Text style={styles.modalTitle}>Edit Profile</Text>
                <TouchableOpacity onPress={() => setShowEditProfile(false)}>
                  <Ionicons name="close" size={24} color="#6b7280" />
                </TouchableOpacity>
              </View>

              {message.text ? (
                <View style={[styles.messageBox, message.type === 'success' ? styles.messageSuccess : styles.messageError]}>
                  <Ionicons 
                    name={message.type === 'success' ? 'checkmark-circle' : 'alert-circle'} 
                    size={20} 
                    color="#fff" 
                  />
                  <Text style={styles.messageText}>{message.text}</Text>
                </View>
              ) : null}

              <View style={styles.formGroup}>
                <Text style={styles.formLabel}>Name</Text>
                <TextInput
                  style={styles.formInput}
                  value={profileForm.name}
                  onChangeText={(text) => setProfileForm({ ...profileForm, name: text })}
                  placeholder="Enter your name"
                  placeholderTextColor="#9ca3af"
                />
              </View>

              <View style={styles.formGroup}>
                <Text style={styles.formLabel}>Email</Text>
                <TextInput
                  style={styles.formInput}
                  value={profileForm.email}
                  onChangeText={(text) => setProfileForm({ ...profileForm, email: text })}
                  placeholder="Enter your email"
                  placeholderTextColor="#9ca3af"
                  keyboardType="email-address"
                  autoCapitalize="none"
                />
              </View>

              <View style={styles.modalActions}>
                <TouchableOpacity 
                  style={styles.modalButtonSecondary}
                  onPress={() => setShowEditProfile(false)}
                  disabled={isSubmitting}
                >
                  <Text style={styles.modalButtonSecondaryText}>Cancel</Text>
                </TouchableOpacity>

                <TouchableOpacity 
                  style={[styles.modalButtonPrimary, isSubmitting && styles.modalButtonDisabled]}
                  onPress={handleUpdateProfile}
                  disabled={isSubmitting}
                >
                  {isSubmitting ? (
                    <ActivityIndicator color="#fff" />
                  ) : (
                    <Text style={styles.modalButtonPrimaryText}>Save Changes</Text>
                  )}
                </TouchableOpacity>
              </View>
            </View>
          </View>
        </Modal>

        {/* Change Password Modal */}
        <Modal
          visible={showChangePassword}
          animationType="slide"
          transparent={true}
          onRequestClose={() => setShowChangePassword(false)}
        >
          <View style={styles.modalOverlay}>
            <View style={styles.modalContent}>
              <View style={styles.modalHeader}>
                <Text style={styles.modalTitle}>Change Password</Text>
                <TouchableOpacity onPress={() => setShowChangePassword(false)}>
                  <Ionicons name="close" size={24} color="#6b7280" />
                </TouchableOpacity>
              </View>

              {message.text ? (
                <View style={[styles.messageBox, message.type === 'success' ? styles.messageSuccess : styles.messageError]}>
                  <Ionicons 
                    name={message.type === 'success' ? 'checkmark-circle' : 'alert-circle'} 
                    size={20} 
                    color="#fff" 
                  />
                  <Text style={styles.messageText}>{message.text}</Text>
                </View>
              ) : null}

              <View style={styles.formGroup}>
                <Text style={styles.formLabel}>Current Password</Text>
                <TextInput
                  style={styles.formInput}
                  value={passwordForm.current_password}
                  onChangeText={(text) => setPasswordForm({ ...passwordForm, current_password: text })}
                  placeholder="Enter current password"
                  placeholderTextColor="#9ca3af"
                  secureTextEntry
                />
              </View>

              <View style={styles.formGroup}>
                <Text style={styles.formLabel}>New Password</Text>
                <TextInput
                  style={styles.formInput}
                  value={passwordForm.password}
                  onChangeText={(text) => setPasswordForm({ ...passwordForm, password: text })}
                  placeholder="Enter new password"
                  placeholderTextColor="#9ca3af"
                  secureTextEntry
                />
              </View>

              <View style={styles.formGroup}>
                <Text style={styles.formLabel}>Confirm New Password</Text>
                <TextInput
                  style={styles.formInput}
                  value={passwordForm.password_confirmation}
                  onChangeText={(text) => setPasswordForm({ ...passwordForm, password_confirmation: text })}
                  placeholder="Confirm new password"
                  placeholderTextColor="#9ca3af"
                  secureTextEntry
                />
              </View>

              <View style={styles.modalActions}>
                <TouchableOpacity 
                  style={styles.modalButtonSecondary}
                  onPress={() => setShowChangePassword(false)}
                  disabled={isSubmitting}
                >
                  <Text style={styles.modalButtonSecondaryText}>Cancel</Text>
                </TouchableOpacity>

                <TouchableOpacity 
                  style={[styles.modalButtonPrimary, isSubmitting && styles.modalButtonDisabled]}
                  onPress={handleChangePassword}
                  disabled={isSubmitting}
                >
                  {isSubmitting ? (
                    <ActivityIndicator color="#fff" />
                  ) : (
                    <Text style={styles.modalButtonPrimaryText}>Change Password</Text>
                  )}
                </TouchableOpacity>
              </View>
            </View>
          </View>
        </Modal>

        {/* Image Picker Modal */}
        <Modal
          visible={showImagePicker}
          animationType="slide"
          transparent={true}
          onRequestClose={() => setShowImagePicker(false)}
        >
          <View style={styles.modalOverlay}>
            <View style={styles.imagePickerModal}>
              <View style={styles.modalHeader}>
                <Text style={styles.modalTitle}>Upload Profile Picture</Text>
                <TouchableOpacity onPress={() => setShowImagePicker(false)}>
                  <Ionicons name="close" size={24} color="#6b7280" />
                </TouchableOpacity>
              </View>

              {message.text ? (
                <View style={[styles.messageBox, message.type === 'success' ? styles.messageSuccess : styles.messageError]}>
                  <Ionicons 
                    name={message.type === 'success' ? 'checkmark-circle' : 'alert-circle'} 
                    size={20} 
                    color="#fff" 
                  />
                  <Text style={styles.messageText}>{message.text}</Text>
                </View>
              ) : null}

              {isSubmitting ? (
                <View style={styles.loadingContainer}>
                  <ActivityIndicator size="large" color="#10b981" />
                  <Text style={styles.loadingText}>Uploading...</Text>
                </View>
              ) : (
                <View style={styles.imagePickerOptions}>
                  <TouchableOpacity 
                    style={styles.imagePickerOption}
                    onPress={takePhoto}
                  >
                    <View style={styles.imagePickerIconBox}>
                      <Ionicons name="camera" size={32} color="#10b981" />
                    </View>
                    <Text style={styles.imagePickerOptionText}>Take Photo</Text>
                  </TouchableOpacity>

                  <TouchableOpacity 
                    style={styles.imagePickerOption}
                    onPress={pickImage}
                  >
                    <View style={styles.imagePickerIconBox}>
                      <Ionicons name="images" size={32} color="#10b981" />
                    </View>
                    <Text style={styles.imagePickerOptionText}>Choose from Library</Text>
                  </TouchableOpacity>
                </View>
              )}

              <TouchableOpacity 
                style={styles.modalButtonSecondary}
                onPress={() => setShowImagePicker(false)}
                disabled={isSubmitting}
              >
                <Text style={styles.modalButtonSecondaryText}>Cancel</Text>
              </TouchableOpacity>
            </View>
          </View>
        </Modal>

        {/* Settings Modal */}
        <Modal
          visible={showSettings}
          animationType="slide"
          transparent={false}
          onRequestClose={() => setShowSettings(false)}
        >
          <View style={{ flex: 1, backgroundColor: colors.background }}>
            <View style={styles.settingsContainer}>
              {/* Header */}
              <View style={[styles.settingsHeader, { paddingTop: 50 }]}>
                <TouchableOpacity onPress={() => setShowSettings(false)}>
                  <Ionicons name="arrow-back" size={24} color="#10b981" />
                </TouchableOpacity>
                <Text style={styles.settingsHeaderTitle}>Settings</Text>
                <View style={{ width: 24 }} />
              </View>

              <ScrollView style={styles.settingsScrollContent}>
                {/* Profile & Security Section */}
                <View style={styles.section}>
                  <View style={styles.sectionHeaderRow}>
                    <Ionicons name="person-circle" size={20} color="#10b981" />
                    <Text style={styles.sectionTitle}>Profile & Security</Text>
                  </View>
                  
                  <TouchableOpacity 
                    style={styles.settingItem}
                    onPress={() => {
                      setPasswordForm({ name: user.name, email: user.email });
                      setShowEditProfile(true);
                      setShowSettings(false);
                    }}
                  >
                    <View style={styles.settingItemLeft}>
                      <View style={styles.settingIconBox}>
                        <Ionicons name="create-outline" size={20} color="#10b981" />
                      </View>
                      <View style={styles.settingItemText}>
                        <Text style={styles.settingItemTitle}>Edit Profile</Text>
                        <Text style={styles.settingItemSubtitle}>
                          Update your name and email
                        </Text>
                      </View>
                    </View>
                    <Ionicons name="chevron-forward" size={20} color="#9ca3af" />
                  </TouchableOpacity>

                  <TouchableOpacity 
                    style={styles.settingItem}
                    onPress={() => {
                      setPasswordForm({ current_password: '', password: '', password_confirmation: '' });
                      setShowChangePassword(true);
                      setShowSettings(false);
                    }}
                  >
                    <View style={styles.settingItemLeft}>
                      <View style={styles.settingIconBox}>
                        <Ionicons name="lock-closed-outline" size={20} color="#10b981" />
                      </View>
                      <View style={styles.settingItemText}>
                        <Text style={styles.settingItemTitle}>Change Password</Text>
                        <Text style={styles.settingItemSubtitle}>
                          Update your account password
                        </Text>
                      </View>
                    </View>
                    <Ionicons name="chevron-forward" size={20} color="#9ca3af" />
                  </TouchableOpacity>

                  <TouchableOpacity 
                    style={styles.settingItem}
                    onPress={() => {
                      setShowImagePicker(true);
                      setShowSettings(false);
                    }}
                  >
                    <View style={styles.settingItemLeft}>
                      <View style={styles.settingIconBox}>
                        <Ionicons name="camera-outline" size={20} color="#10b981" />
                      </View>
                      <View style={styles.settingItemText}>
                        <Text style={styles.settingItemTitle}>Profile Picture</Text>
                        <Text style={styles.settingItemSubtitle}>
                          Upload or take a new photo
                        </Text>
                      </View>
                    </View>
                    <Ionicons name="chevron-forward" size={20} color="#9ca3af" />
                  </TouchableOpacity>
                </View>

                {/* Appearance Section */}
                <View style={styles.section}>
                  <View style={styles.sectionHeaderRow}>
                    <Ionicons name="color-palette" size={20} color="#10b981" />
                    <Text style={styles.sectionTitle}>Appearance</Text>
                  </View>
                  
                  <View style={styles.settingItem}>
                    <View style={styles.settingItemLeft}>
                      <View style={styles.settingIconBox}>
                        <Ionicons name={isDark ? "moon" : "sunny"} size={20} color="#10b981" />
                      </View>
                      <View style={styles.settingItemText}>
                        <Text style={styles.settingItemTitle}>Dark Mode</Text>
                        <Text style={styles.settingItemSubtitle}>
                          {isDark ? 'Dark theme enabled' : 'Light theme enabled'}
                        </Text>
                      </View>
                    </View>
                    <Switch
                      value={isDark}
                      onValueChange={toggleTheme}
                      trackColor={{ false: '#d1d5db', true: '#10b981' }}
                      thumbColor={isDark ? '#fff' : '#f3f4f6'}
                    />
                  </View>
                </View>

                {/* About Section */}
                <View style={styles.section}>
                  <View style={styles.sectionHeaderRow}>
                    <Ionicons name="information-circle" size={20} color="#10b981" />
                    <Text style={styles.sectionTitle}>About</Text>
                  </View>
                  
                  <View style={styles.aboutCard}>
                    <Image 
                      source={require('./assets/usg-logo.png')} 
                      style={styles.aboutLogo}
                      resizeMode="contain"
                    />
                    <Text style={styles.aboutTitle}>U-EventTrack</Text>
                    <Text style={styles.aboutVersion}>Version 2.0.0</Text>
                    <Text style={styles.aboutDescription}>
                      Digital attendance system for Mindoro State University, Bongabong Campus USG events.
                    </Text>
                    
                    <View style={styles.aboutDivider} />
                    
                    <Text style={styles.aboutFeaturesTitle}>Features</Text>
                    <View style={styles.aboutFeatures}>
                      <View style={styles.aboutFeatureItem}>
                        <Ionicons name="scan" size={16} color="#10b981" />
                        <Text style={styles.aboutFeatureText}>Face Recognition</Text>
                      </View>
                      <View style={styles.aboutFeatureItem}>
                        <Ionicons name="qr-code" size={16} color="#10b981" />
                        <Text style={styles.aboutFeatureText}>QR Code Scanning</Text>
                      </View>
                      <View style={styles.aboutFeatureItem}>
                        <Ionicons name="location" size={16} color="#10b981" />
                        <Text style={styles.aboutFeatureText}>GPS Verification</Text>
                      </View>
                      <View style={styles.aboutFeatureItem}>
                        <Ionicons name="calendar" size={16} color="#10b981" />
                        <Text style={styles.aboutFeatureText}>Event Management</Text>
                      </View>
                      <View style={styles.aboutFeatureItem}>
                        <Ionicons name="stats-chart" size={16} color="#10b981" />
                        <Text style={styles.aboutFeatureText}>Attendance Analytics</Text>
                      </View>
                      <View style={styles.aboutFeatureItem}>
                        <Ionicons name="notifications" size={16} color="#10b981" />
                        <Text style={styles.aboutFeatureText}>Real-time Notifications</Text>
                      </View>
                    </View>
                  </View>
                </View>

                <View style={styles.settingsFooter}>
                  <Text style={styles.settingsFooterText}>
                    © {new Date().getFullYear()} MinSU Bongabong Campus
                  </Text>
                  <Text style={styles.settingsFooterText}>
                    University Student Government
                  </Text>
                </View>
              </ScrollView>
            </View>
          </View>
        </Modal>
      </LinearGradient>
    );
  }

  // Home screen (not logged in)
  if (loading) {
    return (
      <LinearGradient
        colors={['#D7F5DC', '#E8F5E9', '#F0FDF4']}
        start={{ x: 0, y: 0 }}
        end={{ x: 1, y: 1 }}
        style={[styles.container, { justifyContent: 'center', alignItems: 'center' }]}
      >
        <StatusBar 
          style={isDark ? "light" : "dark"} 
          backgroundColor="transparent"
          translucent={false}
        />
        <ActivityIndicator size="large" color="#10b981" />
        <Text style={{ marginTop: 12, color: '#10b981', fontWeight: '600' }}>Loading...</Text>
      </LinearGradient>
    );
  }

  return (
    <View style={styles.container}>
      <StatusBar 
        style="dark"
        backgroundColor="transparent"
        translucent={false}
      />

      <KeyboardAvoidingView 
        behavior={Platform.OS === 'ios' ? 'padding' : 'height'}
        style={{ flex: 1 }}
      >
        <LinearGradient
          colors={['#D7F5DC', '#E8F5E9', '#F0FDF4']}
          start={{ x: 0, y: 0 }}
          end={{ x: 1, y: 1 }}
          style={{ flex: 1 }}
        >
          <ScrollView 
            contentContainerStyle={{ 
              flexGrow: 1,
              paddingTop: 60,
            }}
            showsVerticalScrollIndicator={false}
            keyboardShouldPersistTaps="handled"
          >
            {/* Top Actions */}
            <View style={styles.landingTopActions}>
              <TouchableOpacity 
                style={styles.landingLogInButton}
                onPress={() => setShowLoginModal(true)}
              >
                <Text style={styles.landingLogInButtonText}>Log in</Text>
              </TouchableOpacity>
              <TouchableOpacity style={styles.landingCloseButton}>
                <Ionicons name="close" size={24} color="#000" />
              </TouchableOpacity>
            </View>

            {/* Hero Section */}
            <View style={styles.landingHero}>
              <Text style={styles.landingTitle}>Join U-EventTrack</Text>
              <Text style={styles.landingSubtitle}>
                Track attendance at Mindoro State University events
              </Text>

              {/* Illustration Placeholder */}
              <View style={styles.landingIllustration}>
                <View style={{
                  width: 120,
                  height: 120,
                  borderRadius: 60,
                  backgroundColor: '#ffffff',
                  justifyContent: 'center',
                  alignItems: 'center',
                  overflow: 'hidden',
                  borderWidth: 4,
                  borderColor: '#10b981',
                  shadowColor: '#000',
                  shadowOffset: { width: 0, height: 4 },
                  shadowOpacity: 0.1,
                  shadowRadius: 12,
                  elevation: 5,
                }}>
                  <Image 
                    source={require('./assets/usg-logo.png')} 
                    style={{ width: '100%', height: '100%' }}
                    resizeMode="cover"
                  />
                </View>
              </View>
            </View>

            {/* Action Buttons */}
            <View style={styles.landingActions}>
              <TouchableOpacity 
                style={styles.landingSignUpButton}
                onPress={() => setShowRegisterModal(true)}
              >
                <Ionicons name="person-add-outline" size={20} color="#fff" />
                <Text style={styles.landingSignUpButtonText}>Sign Up</Text>
              </TouchableOpacity>

              {/* Divider */}
              <View style={styles.landingDivider}>
                <View style={styles.landingDividerLine} />
                <Text style={styles.landingDividerText}>or</Text>
                <View style={styles.landingDividerLine} />
              </View>

              <TouchableOpacity 
                style={styles.landingLoginButton}
                onPress={() => setShowLoginModal(true)}
              >
                <Ionicons name="log-in-outline" size={20} color="#10b981" />
                <Text style={styles.landingLoginButtonText}>Login</Text>
              </TouchableOpacity>

              {/* Already have account - Removed since we have Login button */}

              {/* Trouble signing in */}
              <TouchableOpacity style={{ alignItems: 'center', marginTop: 12 }}>
                <Text style={styles.landingTroubleText}>Trouble signing in?</Text>
              </TouchableOpacity>
            </View>

            {/* Footer */}
            <View style={styles.landingFooter}>
              <Text style={styles.landingFooterTerms}>By continuing, you agree to</Text>
              <Text style={styles.landingFooterTerms}>U-EventTrack's Terms & Privacy Policy</Text>
            </View>
          </ScrollView>
        </LinearGradient>
      </KeyboardAvoidingView>

      {/* Login Modal */}
      <LoginModal 
        visible={showLoginModal} 
        onClose={() => setShowLoginModal(false)}
        onLogin={handleLogin}
        onSuccess={(userData) => {
          setShowLoginModal(false);
          Alert.alert('Success', `Welcome back, ${userData.name}!`);
        }}
      />

      {/* Register Modal */}
      <RegisterModal 
        visible={showRegisterModal} 
        onClose={() => setShowRegisterModal(false)}
        onSuccess={() => {
          setShowRegisterModal(false);
          Alert.alert('Success', 'Account created! Please sign in.');
          setShowLoginModal(true);
        }}
      />

      {/* Event Details Modal */}
      <EventDetailsModal
        visible={showEventDetails}
        event={selectedEvent}
        onClose={() => {
          setShowEventDetails(false);
          setSelectedEvent(null);
        }}
        formatDate={formatDate}
        formatTime={formatTime}
      />
    </View>
  );
}


// Login Modal Component
function LoginModal({ visible, onClose, onLogin, onSuccess }) {
  const { colors } = useTheme();
  const styles = createStyles(colors);
  
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [loading, setLoading] = useState(false);
  const [showPassword, setShowPassword] = useState(false);
  const [rememberMe, setRememberMe] = useState(false);

  // Load saved credentials when modal opens
  useEffect(() => {
    if (visible) {
      loadSavedCredentials();
    }
  }, [visible]);

  const loadSavedCredentials = async () => {
    try {
      const savedEmail = await AsyncStorage.getItem('savedEmail');
      const savedPassword = await AsyncStorage.getItem('savedPassword');
      const savedRememberMe = await AsyncStorage.getItem('rememberMe');
      
      if (savedRememberMe === 'true' && savedEmail && savedPassword) {
        setEmail(savedEmail);
        setPassword(savedPassword);
        setRememberMe(true);
      }
    } catch (error) {
      console.log('Error loading saved credentials:', error);
      // Ignore AsyncStorage errors - continue without saved credentials
    }
  };

  const handleSubmit = async () => {
    if (!email || !password) {
      Alert.alert('Error', 'Please enter both email and password');
      return;
    }

    setLoading(true);
    const result = await onLogin(email, password);
    setLoading(false);

    if (result.success) {
      // Save credentials if Remember Me is checked
      if (rememberMe) {
        try {
          await AsyncStorage.setItem('savedEmail', email);
          await AsyncStorage.setItem('savedPassword', password);
          await AsyncStorage.setItem('rememberMe', 'true');
        } catch (error) {
          console.log('Error saving credentials:', error);
        }
      } else {
        // Clear saved credentials if Remember Me is unchecked
        try {
          await AsyncStorage.removeItem('savedEmail');
          await AsyncStorage.removeItem('savedPassword');
          await AsyncStorage.removeItem('rememberMe');
        } catch (error) {
          console.log('Error clearing credentials:', error);
        }
      }

      onSuccess(result.user);
      setEmail('');
      setPassword('');
      setRememberMe(false);
    } else {
      Alert.alert('Login Failed', result.message);
    }
  };

  return (
    <Modal visible={visible} animationType="slide" transparent={true} onRequestClose={onClose}>
      <KeyboardAvoidingView 
        style={styles.modalOverlay}
        behavior={Platform.OS === 'ios' ? 'padding' : 'height'}
      >
        <View style={styles.modalContent}>
          <View style={styles.modalHeader}>
            <Text style={styles.modalTitle}>Sign In</Text>
            <TouchableOpacity onPress={onClose} style={styles.closeButton}>
              <Text style={styles.closeButtonText}>✕</Text>
            </TouchableOpacity>
          </View>

          <View style={styles.modalBody}>
            <View style={styles.inputGroup}>
              <Text style={styles.label}>Email</Text>
              <TextInput
                style={styles.input}
                placeholder="your.email@minsu.edu.ph"
                placeholderTextColor={colors.placeholder}
                value={email}
                onChangeText={setEmail}
                keyboardType="email-address"
                autoCapitalize="none"
                autoCorrect={false}
                editable={!loading}
              />
            </View>

            <View style={styles.inputGroup}>
              <Text style={styles.label}>Password</Text>
              <View style={styles.passwordInputContainer}>
                <TextInput
                  style={styles.passwordInput}
                  placeholder="Enter your password"
                  placeholderTextColor={colors.placeholder}
                  value={password}
                  onChangeText={setPassword}
                  secureTextEntry={!showPassword}
                  autoCapitalize="none"
                  editable={!loading}
                />
                <TouchableOpacity 
                  style={styles.eyeIcon}
                  onPress={() => setShowPassword(!showPassword)}
                >
                  <Ionicons 
                    name={showPassword ? 'eye-off' : 'eye'} 
                    size={20} 
                    color="#6b7280" 
                  />
                </TouchableOpacity>
              </View>
            </View>

            {/* Remember Me Checkbox */}
            <View style={styles.rememberMeContainer}>
              <TouchableOpacity 
                style={styles.rememberMeRow}
                onPress={() => setRememberMe(!rememberMe)}
                activeOpacity={0.7}
              >
                <View style={[styles.checkbox, rememberMe && styles.checkboxChecked]}>
                  {rememberMe && (
                    <Ionicons name="checkmark" size={16} color="#fff" />
                  )}
                </View>
                <Text style={styles.rememberMeText}>Remember Me</Text>
              </TouchableOpacity>
            </View>

            <TouchableOpacity 
              style={[styles.modalButton, loading && styles.buttonDisabled]}
              onPress={handleSubmit}
              disabled={loading}
            >
              {loading ? (
                <ActivityIndicator color="#fff" />
              ) : (
                <Text style={styles.modalButtonText}>Sign In</Text>
              )}
            </TouchableOpacity>
          </View>
        </View>
      </KeyboardAvoidingView>
    </Modal>
  );
}

// Register Modal Component
function RegisterModal({ visible, onClose, onSuccess }) {
  const { colors } = useTheme();
  const styles = createStyles(colors);
  
  const [formData, setFormData] = useState({
    student_id: '',
    first_name: '',
    last_name: '',
    email: '',
    course: '',
    year_level: '',
    password: '',
    password_confirmation: '',
  });
  const [loading, setLoading] = useState(false);
  const [showPassword, setShowPassword] = useState(false);
  const [showConfirmPassword, setShowConfirmPassword] = useState(false);

  const updateField = (field, value) => {
    setFormData(prev => ({ ...prev, [field]: value }));
  };

  const handleRegister = async () => {
    if (!formData.student_id || !formData.first_name || !formData.last_name || 
        !formData.email || !formData.course || !formData.password) {
      Alert.alert('Error', 'Please fill in all fields');
      return;
    }

    if (formData.password !== formData.password_confirmation) {
      Alert.alert('Error', 'Passwords do not match');
      return;
    }

    if (formData.password.length < 6) {
      Alert.alert('Error', 'Password must be at least 6 characters');
      return;
    }

    setLoading(true);
    try {
      await axios.post(`${API_URL}/register-student`, {
        student_id: formData.student_id.trim(),
        first_name: formData.first_name.trim(),
        last_name: formData.last_name.trim(),
        email: formData.email.trim(),
        course: formData.course.trim(),
        year_level: parseInt(formData.year_level),
        password: formData.password,
        password_confirmation: formData.password_confirmation,
      });

      onSuccess();
      setFormData({
        student_id: '',
        first_name: '',
        last_name: '',
        email: '',
        course: '',
        year_level: '',
        password: '',
        password_confirmation: '',
      });
    } catch (error) {
      console.log('Registration error:', error);
      console.log('Error response:', error.response);
      
      const message = error.response?.data?.message || 'Registration failed';
      const errors = error.response?.data?.errors;
      
      if (errors) {
        const errorMessages = Object.values(errors).flat().join('\n');
        Alert.alert('Registration Failed', errorMessages);
      } else {
        // Show more detailed error message
        const detailedMessage = error.response 
          ? `${message}\n\nStatus: ${error.response.status}\nDetails: ${JSON.stringify(error.response.data)}`
          : 'Network error. Please check your connection and ensure the backend server is running.';
        Alert.alert('Registration Failed', detailedMessage);
      }
    } finally {
      setLoading(false);
    }
  };

  return (
    <Modal visible={visible} animationType="slide" transparent={true} onRequestClose={onClose}>
      <KeyboardAvoidingView 
        style={styles.modalOverlay}
        behavior={Platform.OS === 'ios' ? 'padding' : 'height'}
      >
        <View style={[styles.modalContent, styles.modalContentLarge]}>
          <View style={styles.modalHeader}>
            <Text style={styles.modalTitle}>Register as Student</Text>
            <TouchableOpacity onPress={onClose} style={styles.closeButton}>
              <Text style={styles.closeButtonText}>✕</Text>
            </TouchableOpacity>
          </View>

          <ScrollView style={styles.modalBody}>
            <View style={styles.inputGroup}>
              <Text style={styles.label}>Student ID</Text>
              <TextInput
                style={styles.input}
                placeholder="e.g., 2021-00123"
                placeholderTextColor={colors.placeholder}
                value={formData.student_id}
                onChangeText={(val) => updateField('student_id', val)}
                autoCapitalize="none"
                editable={!loading}
              />
            </View>

            <View style={styles.inputGroup}>
              <Text style={styles.label}>First Name</Text>
              <TextInput
                style={styles.input}
                placeholder="Juan"
                placeholderTextColor={colors.placeholder}
                value={formData.first_name}
                onChangeText={(val) => updateField('first_name', val)}
                editable={!loading}
              />
            </View>

            <View style={styles.inputGroup}>
              <Text style={styles.label}>Last Name</Text>
              <TextInput
                style={styles.input}
                placeholder="Dela Cruz"
                placeholderTextColor={colors.placeholder}
                value={formData.last_name}
                onChangeText={(val) => updateField('last_name', val)}
                editable={!loading}
              />
            </View>

            <View style={styles.inputGroup}>
              <Text style={styles.label}>Email</Text>
              <TextInput
                style={styles.input}
                placeholder="juan.delacruz@minsu.edu.ph"
                placeholderTextColor={colors.placeholder}
                value={formData.email}
                onChangeText={(val) => updateField('email', val)}
                keyboardType="email-address"
                autoCapitalize="none"
                editable={!loading}
              />
            </View>

            <View style={styles.inputGroup}>
              <Text style={styles.label}>Course</Text>
              <View style={styles.pickerContainer}>
                <Picker
                  selectedValue={formData.course}
                  onValueChange={(val) => updateField('course', val)}
                  style={styles.picker}
                  enabled={!loading}
                >
                  <Picker.Item label="Select your course" value="" />
                  <Picker.Item label="BSEED" value="BSEED" />
                  <Picker.Item label="BSIT" value="BSIT" />
                  <Picker.Item label="BSCPE" value="BSCPE" />
                  <Picker.Item label="BSFI" value="BSFI" />
                  <Picker.Item label="BSHM" value="BSHM" />
                  <Picker.Item label="BSCRIM" value="BSCRIM" />
                  <Picker.Item label="BSPOLSCI" value="BSPOLSCI" />
                </Picker>
              </View>
            </View>

            <View style={styles.inputGroup}>
              <Text style={styles.label}>Year Level</Text>
              <View style={styles.pickerContainer}>
                <Picker
                  selectedValue={formData.year_level}
                  onValueChange={(val) => updateField('year_level', val)}
                  style={styles.picker}
                  enabled={!loading}
                >
                  <Picker.Item label="Select your year level" value="" />
                  <Picker.Item label="Year 1" value="1" />
                  <Picker.Item label="Year 2" value="2" />
                  <Picker.Item label="Year 3" value="3" />
                  <Picker.Item label="Year 4" value="4" />
                </Picker>
              </View>
            </View>

            <View style={styles.inputGroup}>
              <Text style={styles.label}>Password</Text>
              <View style={styles.passwordInputContainer}>
                <TextInput
                  style={styles.passwordInput}
                  placeholder="At least 6 characters"
                  placeholderTextColor={colors.placeholder}
                  value={formData.password}
                  onChangeText={(val) => updateField('password', val)}
                  secureTextEntry={!showPassword}
                  autoCapitalize="none"
                  editable={!loading}
                />
                <TouchableOpacity 
                  style={styles.eyeIcon}
                  onPress={() => setShowPassword(!showPassword)}
                >
                  <Ionicons 
                    name={showPassword ? 'eye-off' : 'eye'} 
                    size={20} 
                    color="#6b7280" 
                  />
                </TouchableOpacity>
              </View>
            </View>

            <View style={styles.inputGroup}>
              <Text style={styles.label}>Confirm Password</Text>
              <View style={styles.passwordInputContainer}>
                <TextInput
                  style={styles.passwordInput}
                  placeholder="Re-enter password"
                  placeholderTextColor={colors.placeholder}
                  value={formData.password_confirmation}
                  onChangeText={(val) => updateField('password_confirmation', val)}
                  secureTextEntry={!showConfirmPassword}
                  autoCapitalize="none"
                  editable={!loading}
                />
                <TouchableOpacity 
                  style={styles.eyeIcon}
                  onPress={() => setShowConfirmPassword(!showConfirmPassword)}
                >
                  <Ionicons 
                    name={showConfirmPassword ? 'eye-off' : 'eye'} 
                    size={20} 
                    color="#6b7280" 
                  />
                </TouchableOpacity>
              </View>
            </View>

            <TouchableOpacity 
              style={[styles.modalButton, loading && styles.buttonDisabled]}
              onPress={handleRegister}
              disabled={loading}
            >
              {loading ? (
                <ActivityIndicator color="#fff" />
              ) : (
                <Text style={styles.modalButtonText}>Create Account</Text>
              )}
            </TouchableOpacity>
          </ScrollView>
        </View>
      </KeyboardAvoidingView>
    </Modal>
  );
}
