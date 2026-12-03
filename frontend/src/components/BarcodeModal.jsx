import { useRef, useState, useEffect } from 'react';
import Barcode from 'react-barcode';
import Modal from './Modal';
import html2canvas from 'html2canvas';
import jsPDF from 'jspdf';
import { getEventBarcode, refreshEventBarcode } from '../api/eventBarcodeApi';
import { toast } from 'react-toastify';

export default function BarcodeModal({ event, onClose }) {
  const printRef = useRef();
  const [barcodeData, setBarcodeData] = useState(null);
  const [loading, setLoading] = useState(false);
  const [refreshing, setRefreshing] = useState(false);
  const [timeRemaining, setTimeRemaining] = useState(0);
  const intervalRef = useRef(null);

  useEffect(() => {
    if (event) {
      fetchBarcode();
    }
    
    return () => {
      if (intervalRef.current) {
        clearInterval(intervalRef.current);
      }
    };
  }, [event]);

  useEffect(() => {
    // Update countdown every second
    if (barcodeData && barcodeData.remaining_minutes > 0) {
      intervalRef.current = setInterval(() => {
        const expiresAt = new Date(barcodeData.expires_at);
        const now = new Date();
        const diff = Math.floor((expiresAt - now) / 1000); // seconds
        
        if (diff <= 0) {
          // Auto-refresh when expired
          fetchBarcode();
        } else {
          setTimeRemaining(diff);
        }
      }, 1000);
      
      return () => clearInterval(intervalRef.current);
    }
  }, [barcodeData]);

  const fetchBarcode = async () => {
    if (!event) return;
    
    setLoading(true);
    try {
      const data = await getEventBarcode(event.id);
      setBarcodeData(data);
      setTimeRemaining(data.remaining_minutes * 60);
    } catch (error) {
      console.error('Error fetching barcode:', error);
      toast.error('Failed to load event barcode');
    } finally {
      setLoading(false);
    }
  };

  const handleRefresh = async () => {
    if (!event) return;
    
    setRefreshing(true);
    try {
      const data = await refreshEventBarcode(event.id);
      setBarcodeData(data);
      setTimeRemaining(data.remaining_minutes * 60);
      toast.success('Barcode refreshed successfully');
    } catch (error) {
      console.error('Error refreshing barcode:', error);
      toast.error('Failed to refresh barcode');
    } finally {
      setRefreshing(false);
    }
  };

  const formatTimeRemaining = (seconds) => {
    const mins = Math.floor(seconds / 60);
    const secs = seconds % 60;
    return `${mins}:${secs.toString().padStart(2, '0')}`;
  };

  const handleDownload = async () => {
    try {
      const element = printRef.current;
      
      // Create canvas from the element
      const canvas = await html2canvas(element, {
        scale: 2,
        backgroundColor: '#ffffff',
        logging: false,
      });

      // Calculate PDF dimensions (A4 size)
      const imgWidth = 210; // A4 width in mm
      const imgHeight = (canvas.height * imgWidth) / canvas.width;
      
      // Create PDF
      const pdf = new jsPDF('p', 'mm', 'a4');
      const imgData = canvas.toDataURL('image/png');
      
      // Add image to PDF (centered)
      const xOffset = 0;
      const yOffset = (297 - imgHeight) / 2; // Center vertically on A4 (297mm height)
      
      pdf.addImage(imgData, 'PNG', xOffset, yOffset, imgWidth, imgHeight);
      
      // Download the PDF
      const fileName = `${event.event_name.replace(/[^a-z0-9]/gi, '_')}_Barcode.pdf`;
      pdf.save(fileName);
    } catch (error) {
      console.error('Error generating PDF:', error);
      toast.error('Failed to generate PDF. Please try again.');
    }
  };

  if (!event) return null;

  const barcodeValue = barcodeData?.token || `EVENT-${event.id}`;

  return (
    <Modal open={!!event} onClose={onClose} maxWidth="max-w-2xl">
      <div className="relative bg-white dark:bg-gray-900 rounded-xl overflow-hidden">
        {/* Close Button */}
        <button
          onClick={onClose}
          className="absolute top-4 right-4 z-10 p-2 rounded-lg bg-white/90 dark:bg-gray-800/90 hover:bg-white dark:hover:bg-gray-800 shadow-md transition-all hover:scale-105"
        >
          <svg className="w-5 h-5 text-gray-600 dark:text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M6 18L18 6M6 6l12 12" />
          </svg>
        </button>

        {/* Header Section */}
        <div className="bg-gradient-to-br from-green-500 to-emerald-600 px-6 py-8 text-white text-center">
          <p className="text-xs font-semibold uppercase tracking-wider opacity-90 mb-2">Event Check-In Barcode</p>
          <h2 className="text-2xl font-bold mb-3">{event.event_name}</h2>
          <div className="flex items-center justify-center gap-4 text-xs">
            <div className="flex items-center gap-1.5">
              <svg className="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
              </svg>
              <span>{new Date(event.event_date).toLocaleDateString('en-US', { 
                weekday: 'short',
                year: 'numeric', 
                month: 'short', 
                day: 'numeric' 
              })}</span>
            </div>
            <div className="flex items-center gap-1.5">
              <svg className="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
              </svg>
              <span>{event.venue}</span>
            </div>
          </div>
        </div>

        {/* Content Section */}
        <div ref={printRef} className="px-6 py-6 bg-white dark:bg-gray-900">
          {loading ? (
            <div className="text-center py-8">
              <div className="inline-block w-8 h-8 border-4 border-green-200 border-t-green-600 rounded-full animate-spin mb-3"></div>
              <p className="text-sm text-gray-600 dark:text-gray-400">Loading dynamic barcode...</p>
            </div>
          ) : (
            <>
              {/* Dynamic Barcode Status */}
              {barcodeData && (
                <div className="mb-5 flex items-center justify-between p-3.5 bg-gradient-to-r from-purple-50 to-pink-50 dark:from-purple-900/20 dark:to-pink-900/20 rounded-lg border border-purple-200 dark:border-purple-800">
                  <div className="flex items-center gap-2.5">
                    <div className="w-9 h-9 rounded-full bg-purple-500 flex items-center justify-center flex-shrink-0">
                      <svg className="w-5 h-5 text-white animate-pulse" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                      </svg>
                    </div>
                    <div>
                      <p className="text-xs font-semibold text-purple-900 dark:text-purple-100">Dynamic Security Barcode</p>
                      <p className="text-xs text-purple-700 dark:text-purple-300">
                        Expires in: <span className="font-mono font-semibold">{formatTimeRemaining(timeRemaining)}</span>
                      </p>
                    </div>
                  </div>
                  <button
                    onClick={handleRefresh}
                    disabled={refreshing}
                    className="px-3 py-1.5 bg-purple-600 text-white rounded-lg hover:bg-purple-700 disabled:opacity-50 transition-all flex items-center gap-1.5 text-xs font-medium"
                  >
                    <svg className={`w-3.5 h-3.5 ${refreshing ? 'animate-spin' : ''}`} fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                    </svg>
                    {refreshing ? 'Refreshing...' : 'Refresh Now'}
                  </button>
                </div>
              )}

              {/* Barcode Display - Compact and centered for easy scanning */}
              <div className="bg-white dark:bg-gray-800 rounded-lg border-2 border-dashed border-gray-300 dark:border-gray-700 py-8 px-12 mb-5">
                <div className="barcode-display flex justify-center items-center mb-4">
                  <div className="inline-block bg-white p-6 rounded-lg shadow-md">
                    <div className="flex justify-center" style={{ maxWidth: '100%', overflow: 'hidden' }}>
                      <Barcode
                        key={barcodeValue} 
                        value={barcodeValue}
                        format="CODE128"
                        width={1.2}
                        height={60}
                        displayValue={false}
                        margin={8}
                        background="#ffffff"
                      />
                    </div>
                  </div>
                </div>
                
                {/* Token reference - far from barcode to avoid accidental scanning */}
                <div className="text-center mt-6 pt-4 border-t border-gray-200 dark:border-gray-700">
                  <p className="text-xs text-gray-400 dark:text-gray-500 font-mono">
                    Token ID: {barcodeValue.substring(0, 8)}...
                  </p>
                </div>
                
                <div className="text-center mt-4">
                  <div className="inline-flex items-center gap-2 px-4 py-2 bg-gradient-to-r from-amber-50 to-yellow-50 dark:from-amber-900/20 dark:to-yellow-900/20 rounded-full border border-amber-200 dark:border-amber-800">
                    <svg className="w-5 h-5 text-amber-600 dark:text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M12 18h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                    </svg>
                    <span className="text-sm font-medium text-amber-900 dark:text-amber-200">
                      Scan using UEvent mobile app to check in
                    </span>
                  </div>
                  <div className="flex items-center justify-center gap-4 mt-2">
                    <p className="text-xs text-gray-500 dark:text-gray-400">
                      ⚠️ Barcode expires after 15 minutes
                    </p>
                    {barcodeData?.scan_count > 0 && (
                      <p className="text-xs font-semibold text-green-600 dark:text-green-400">
                        ✓ {barcodeData.scan_count} scans
                      </p>
                    )}
                  </div>
                </div>
              </div>

          {/* Instructions */}
          <div className="bg-blue-50 dark:bg-blue-900/10 rounded-lg border border-blue-200 dark:border-blue-800 p-4">
            <div className="flex items-start gap-2.5 mb-3">
              <div className="flex-shrink-0 w-7 h-7 rounded-full bg-blue-500 flex items-center justify-center">
                <svg className="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
              </div>
              <div className="flex-1">
                <h3 className="text-xs font-semibold text-blue-900 dark:text-blue-100 uppercase tracking-wide mb-2">How It Works</h3>
                <ul className="space-y-1.5 text-xs text-blue-800 dark:text-blue-200">
                  <li className="flex items-start gap-2">
                    <svg className="w-4 h-4 text-green-500 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                      <path fillRule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clipRule="evenodd" />
                    </svg>
                    <span>Display this page on a screen/tablet at the event entrance</span>
                  </li>
                  <li className="flex items-start gap-2">
                    <svg className="w-4 h-4 text-green-500 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                      <path fillRule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clipRule="evenodd" />
                    </svg>
                    <span>Barcode remains valid for 15 minutes (refresh manually if needed)</span>
                  </li>
                  <li className="flex items-start gap-2">
                    <svg className="w-4 h-4 text-green-500 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                      <path fillRule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clipRule="evenodd" />
                    </svg>
                    <span>Students scan the barcode with UEvent mobile app to check in</span>
                  </li>
                  <li className="flex items-start gap-2">
                    <svg className="w-4 h-4 text-green-500 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                      <path fillRule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clipRule="evenodd" />
                    </svg>
                    <span>Monitor check-ins through the Live Attendance dashboard</span>
                  </li>
                </ul>
              </div>
            </div>
          </div>
            </>
          )}
        </div>

        {/* Footer Actions */}
        <div className="px-6 py-4 bg-gray-50 dark:bg-gray-800 border-t border-gray-200 dark:border-gray-700 flex items-center justify-between">
          <div className="text-xs text-gray-500 dark:text-gray-400 font-mono">
            <span className="font-semibold">Event ID:</span> {barcodeValue.substring(0, 30)}...
          </div>
          <div className="flex gap-2">
            <button
              onClick={handleDownload}
              className="px-4 py-2 bg-gradient-to-r from-green-500 to-emerald-600 text-white rounded-lg hover:from-green-600 hover:to-emerald-700 transition-all shadow-md hover:shadow-lg flex items-center gap-2 font-medium text-sm"
            >
              <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
              </svg>
              Download PDF
            </button>
            <button
              onClick={onClose}
              className="px-4 py-2 bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-300 dark:hover:bg-gray-600 transition-colors font-medium text-sm"
            >
              Close
            </button>
          </div>
        </div>
      </div>
    </Modal>
  );
}
