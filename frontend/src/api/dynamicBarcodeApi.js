import api from './axios';

// Generate a new dynamic barcode
export const generateDynamicBarcode = async () => {
  const response = await api.post('/student/barcode/generate');
  return response.data;
};

// Get current barcode status
export const getBarcodeStatus = async () => {
  const response = await api.get('/student/barcode/status');
  return response.data;
};

// Regenerate barcode (invalidate old one)
export const regenerateBarcode = async () => {
  const response = await api.post('/student/barcode/regenerate');
  return response.data;
};
