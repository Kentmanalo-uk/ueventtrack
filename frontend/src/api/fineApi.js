import api from './axios';

// Get all fines (Admin/Officer)
export const getAllFines = async (params = {}) => {
  const response = await api.get('/fines', { params });
  return response.data;
};

// Get student's own fines
export const getStudentFines = async () => {
  const response = await api.get('/student-fines');
  return response.data;
};

// Get fine statistics
export const getFineStatistics = async () => {
  const response = await api.get('/fines/statistics');
  return response.data;
};

// Mark fine as paid
export const markFineAsPaid = async (fineId) => {
  const response = await api.post(`/fines/${fineId}/pay`);
  return response.data;
};

// Waive a fine
export const waiveFine = async (fineId, reason) => {
  const response = await api.post(`/fines/${fineId}/waive`, { reason });
  return response.data;
};

// Get fines report
export const getFinesReport = async (params = {}) => {
  const response = await api.get('/fines/report', { params });
  return response.data;
};

// Apply discount to a fine
export const applyDiscount = async (fineId, percentage, reason) => {
  const response = await api.post(`/fines/${fineId}/discount`, { percentage, reason });
  return response.data;
};

// Remove discount from a fine
export const removeDiscount = async (fineId) => {
  const response = await api.delete(`/fines/${fineId}/discount`);
  return response.data;
};

// Apply bulk discount
export const applyBulkDiscount = async (fineIds, percentage, reason) => {
  const response = await api.post('/fines/bulk-discount', { fine_ids: fineIds, percentage, reason });
  return response.data;
};

// Apply semester-wide discount
export const applySemesterDiscount = async (semester, academicYearId, percentage, reason) => {
  const response = await api.post('/fines/semester-discount', {
    semester,
    academic_year_id: academicYearId,
    percentage,
    reason
  });
  return response.data;
};

// Get semester statistics
export const getSemesterStatistics = async (semester, academicYearId) => {
  const response = await api.get('/fines/semester-statistics', {
    params: { semester, academic_year_id: academicYearId }
  });
  return response.data;
};
