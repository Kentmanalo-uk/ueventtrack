import api from './axios';

// Get or generate dynamic barcode for event
export const getEventBarcode = async (eventId) => {
  const response = await api.get(`/events/${eventId}/barcode`);
  return response.data;
};

// Force refresh event barcode
export const refreshEventBarcode = async (eventId) => {
  const response = await api.post(`/events/${eventId}/barcode/refresh`);
  return response.data;
};
