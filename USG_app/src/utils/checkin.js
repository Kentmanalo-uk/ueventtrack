import * as Location from 'expo-location';
import api from '../config/api';
import { Alert } from 'react-native';

/**
 * Process check-in with automatic GPS location capture
 * @param {string} barcodeData - The scanned barcode (can be event_id or dynamic token)
 * @param {string} verificationMethod - 'barcode', 'facial', or 'manual'
 * @returns {Promise<object>} - Check-in result
 */
export const processCheckin = async (barcodeData, verificationMethod = 'barcode') => {
  try {
    // Determine if this is a dynamic barcode token or legacy event_id
    const isNumericToken = /^\d{11,15}$/.test(barcodeData); // 11-15 digit numeric token
    const isDynamicBarcode = isNumericToken || (barcodeData.length > 50 && /^[A-Za-z0-9+/=]+$/.test(barcodeData));
    
    // Parse event ID from barcode for legacy format
    let eventId = null;
    let requestPayload = {};
    
    console.log('Processing check-in:', {
      barcodeData,
      isNumericToken,
      isDynamicBarcode,
      length: barcodeData.length,
    });
    
    if (isDynamicBarcode) {
      // Send as event_barcode (dynamic token - either numeric or base64)
      requestPayload.event_barcode = barcodeData;
      console.log('Sending as event_barcode:', barcodeData);
    } else {
      // Legacy format: EVENT-{id} or just numeric id
      if (barcodeData.startsWith('EVENT-')) {
        eventId = barcodeData.replace('EVENT-', '');
      } else if (!isNaN(barcodeData)) {
        eventId = barcodeData;
      } else {
        throw new Error('Invalid barcode format. Please scan the official event barcode.');
      }
      requestPayload.event_id = eventId;
      console.log('Sending as event_id:', eventId);
    }

    // Request location permissions
    const { status } = await Location.requestForegroundPermissionsAsync();
    
    let location = null;
    let locationData = {
      location_lat: null,
      location_lng: null,
    };

    if (status === 'granted') {
      try {
        // Get current location with high accuracy
        location = await Location.getCurrentPositionAsync({
          accuracy: Location.Accuracy.High,
          timeout: 10000, // 10 seconds
        });

        locationData = {
          location_lat: location.coords.latitude,
          location_lng: location.coords.longitude,
        };
      } catch (locationError) {
        console.warn('Failed to get location:', locationError);
        // Location is optional, continue with check-in
        // The backend will handle whether location is required for this specific event
      }
    } else {
      console.warn('Location permission denied');
      // Continue anyway - backend will decide if location is mandatory
    }

    // Send check-in request to backend
    console.log('Sending POST request to /checkin with payload:', JSON.stringify(requestPayload, null, 2));
    console.log('Full request:', {
      url: '/checkin',
      method: 'POST',
      payload: {
        ...requestPayload,
        student_identifier: 'authenticated',
        verification_method: verificationMethod,
        ...locationData,
      }
    });
    
    const response = await api.post('/checkin', {
      ...requestPayload,
      student_identifier: 'authenticated', // Student is identified by token
      verification_method: verificationMethod,
      ...locationData,
    });
    
    console.log('Check-in response:', response.data);

    return {
      success: true,
      data: response.data,
      message: response.data.message || 'Check-in successful!',
    };
  } catch (error) {
    console.error('Check-in error:', error);
    
    // Extract meaningful error message
    let errorMessage = 'Check-in failed. Please try again.';
    
    if (error.response?.data) {
      const data = error.response.data;
      errorMessage = data.message || errorMessage;
      
      // Handle specific barcode errors
      if (data.error === 'BARCODE_FORMAT_ERROR' || data.error === 'INVALID_EVENT_BARCODE') {
        errorMessage = 'This barcode is not valid. Please scan the latest barcode displayed by the organizer.';
      } else if (data.error === 'TOKEN_EXPIRED') {
        errorMessage = 'This barcode has expired. Please scan the new barcode from the display screen.';
      }
      
      // Add details if available
      if (data.details) {
        if (data.details.distance_from_venue) {
          errorMessage += `\n\nYou are ${Math.round(data.details.distance_from_venue)}m from the venue.`;
          errorMessage += `\nRequired: Within ${data.details.venue_radius}m`;
        }
        if (data.details.allowed_window_start) {
          errorMessage += `\n\nCheck-in window: ${data.details.allowed_window_start} - ${data.details.allowed_window_end}`;
        }
      }
      
      // Show help message if present
      if (data.help) {
        console.info('Backend help:', data.help);
      }
    } else if (error.message) {
      errorMessage = error.message;
    }

    return {
      success: false,
      error: error.response?.data?.error || 'UNKNOWN_ERROR',
      message: errorMessage,
    };
  }
};

/**
 * Check if student can check in to an event
 * @param {object} event - Event object
 * @returns {object} - { canCheckIn: boolean, reason: string }
 */
export const canCheckInToEvent = (event) => {
  if (!event) {
    return { canCheckIn: false, reason: 'Event not found' };
  }

  if (event.status === 'completed') {
    return { canCheckIn: false, reason: 'Event has ended' };
  }

  if (event.status === 'cancelled') {
    return { canCheckIn: false, reason: 'Event has been cancelled' };
  }

  if (event.status === 'upcoming') {
    return { canCheckIn: false, reason: 'Event has not started yet' };
  }

  if (event.status === 'ongoing') {
    return { canCheckIn: true, reason: 'Ready to check in' };
  }

  return { canCheckIn: false, reason: 'Unknown event status' };
};

/**
 * Display check-in result alert
 * @param {object} result - Result from processCheckin
 */
export const showCheckinResult = (result) => {
  if (result.success) {
    const data = result.data;
    
    Alert.alert(
      '✓ Check-in Successful!',
      `Welcome, ${data.student_name || 'Student'}!\n\n` +
      `Status: ${data.status === 'present' ? 'On Time ✓' : 'Late ⏱'}\n` +
      `${data.course ? `Course: ${data.course}` : ''}\n` +
      `${data.year_level ? `Year: ${data.year_level}` : ''}`,
      [{ text: 'OK', style: 'default' }]
    );
  } else {
    Alert.alert(
      '⚠️ Check-in Failed',
      result.message,
      [
        { text: 'OK', style: 'cancel' },
        result.error === 'LOCATION_VERIFICATION_FAILED' || result.error === 'LOCATION_REQUIRED'
          ? { text: 'Retry', onPress: () => {} }
          : null,
      ].filter(Boolean)
    );
  }
};
