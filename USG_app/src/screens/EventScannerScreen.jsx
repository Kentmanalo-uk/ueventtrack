import React, { useState } from 'react';
import { View, Text, StyleSheet, TouchableOpacity, ActivityIndicator, Alert } from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import BarcodeScanner from '../components/BarcodeScanner';
import { processCheckin, showCheckinResult } from '../utils/checkin';

export default function EventScannerScreen({ navigation }) {
  const [scannerVisible, setScannerVisible] = useState(false);
  const [processing, setProcessing] = useState(false);

  const handleScan = async (barcodeData) => {
    if (processing) return;
    
    setProcessing(true);
    setScannerVisible(false);

    try {
      const result = await processCheckin(barcodeData, 'barcode');
      showCheckinResult(result);
      
      if (result.success) {
        // Navigate to dashboard after successful check-in
        setTimeout(() => {
          navigation.navigate('Dashboard');
        }, 2000);
      } else {
        // On failure, allow retry
        setTimeout(() => {
          setScannerVisible(true);
        }, 1500);
      }
    } catch (error) {
      Alert.alert('Error', 'An unexpected error occurred. Please try again.');
    } finally {
      setProcessing(false);
    }
  };

  return (
    <View style={styles.container}>
      {/* Header */}
      <View style={styles.header}>
        <TouchableOpacity onPress={() => navigation.goBack()} style={styles.backButton}>
          <Ionicons name="arrow-back" size={24} color="#111827" />
        </TouchableOpacity>
        <Text style={styles.headerTitle}>Scan Event Barcode</Text>
        <View style={{ width: 40 }} />
      </View>

      {/* Content */}
      <View style={styles.content}>
        <View style={styles.iconContainer}>
          <Ionicons name="qr-code-outline" size={120} color="#10b981" />
        </View>

        <Text style={styles.title}>Ready to Check In</Text>
        <Text style={styles.description}>
          Scan the event barcode displayed at the venue to check in.{'\n'}
          Make sure you're within the event location.
        </Text>

        <View style={styles.infoBox}>
          <Ionicons name="information-circle-outline" size={20} color="#3b82f6" />
          <Text style={styles.infoText}>
            Your location will be verified automatically
          </Text>
        </View>

        {processing ? (
          <View style={styles.processingContainer}>
            <ActivityIndicator size="large" color="#10b981" />
            <Text style={styles.processingText}>Processing check-in...</Text>
          </View>
        ) : (
          <TouchableOpacity
            style={styles.scanButton}
            onPress={() => setScannerVisible(true)}
          >
            <Ionicons name="scan-outline" size={24} color="#fff" />
            <Text style={styles.scanButtonText}>Open Scanner</Text>
          </TouchableOpacity>
        )}

        <View style={styles.features}>
          <View style={styles.feature}>
            <Ionicons name="checkmark-circle" size={20} color="#10b981" />
            <Text style={styles.featureText}>Instant verification</Text>
          </View>
          <View style={styles.feature}>
            <Ionicons name="location" size={20} color="#10b981" />
            <Text style={styles.featureText}>GPS validated</Text>
          </View>
          <View style={styles.feature}>
            <Ionicons name="time" size={20} color="#10b981" />
            <Text style={styles.featureText}>Real-time tracking</Text>
          </View>
        </View>
      </View>

      {/* Barcode Scanner Modal */}
      <BarcodeScanner
        visible={scannerVisible}
        onClose={() => setScannerVisible(false)}
        onScan={handleScan}
      />
    </View>
  );
}

const styles = StyleSheet.create({
  container: {
    flex: 1,
    backgroundColor: '#f9fafb',
  },
  header: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingHorizontal: 20,
    paddingTop: 60,
    paddingBottom: 20,
    backgroundColor: '#fff',
    borderBottomWidth: 1,
    borderBottomColor: '#e5e7eb',
  },
  backButton: {
    width: 40,
    height: 40,
    borderRadius: 20,
    backgroundColor: '#f3f4f6',
    alignItems: 'center',
    justifyContent: 'center',
  },
  headerTitle: {
    fontSize: 18,
    fontWeight: 'bold',
    color: '#111827',
  },
  content: {
    flex: 1,
    alignItems: 'center',
    justifyContent: 'center',
    paddingHorizontal: 24,
  },
  iconContainer: {
    width: 180,
    height: 180,
    borderRadius: 90,
    backgroundColor: '#f0fdf4',
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: 32,
  },
  title: {
    fontSize: 28,
    fontWeight: 'bold',
    color: '#111827',
    marginBottom: 12,
    textAlign: 'center',
  },
  description: {
    fontSize: 16,
    color: '#6b7280',
    textAlign: 'center',
    lineHeight: 24,
    marginBottom: 24,
  },
  infoBox: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: '#dbeafe',
    paddingHorizontal: 16,
    paddingVertical: 12,
    borderRadius: 12,
    marginBottom: 32,
  },
  infoText: {
    fontSize: 14,
    color: '#1e40af',
    marginLeft: 8,
    fontWeight: '500',
  },
  scanButton: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: '#10b981',
    paddingHorizontal: 32,
    paddingVertical: 16,
    borderRadius: 16,
    elevation: 4,
    shadowColor: '#10b981',
    shadowOffset: { width: 0, height: 4 },
    shadowOpacity: 0.3,
    shadowRadius: 8,
    marginBottom: 32,
  },
  scanButtonText: {
    fontSize: 18,
    fontWeight: 'bold',
    color: '#fff',
    marginLeft: 12,
  },
  processingContainer: {
    alignItems: 'center',
    marginBottom: 32,
  },
  processingText: {
    fontSize: 16,
    color: '#6b7280',
    marginTop: 12,
  },
  features: {
    flexDirection: 'row',
    justifyContent: 'space-around',
    width: '100%',
    marginTop: 20,
  },
  feature: {
    alignItems: 'center',
  },
  featureText: {
    fontSize: 12,
    color: '#6b7280',
    marginTop: 4,
  },
});
