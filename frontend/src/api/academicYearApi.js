import api from './axios';

// Get all academic years
export const getAllAcademicYears = async (params = {}) => {
  const response = await api.get('/academic-years', { params });
  return response.data;
};

// Get active academic year
export const getActiveAcademicYear = async () => {
  const response = await api.get('/academic-years/active');
  return response.data;
};

// Get specific academic year
export const getAcademicYear = async (id) => {
  const response = await api.get(`/academic-years/${id}`);
  return response.data;
};

// Create new academic year
export const createAcademicYear = async (data) => {
  const response = await api.post('/academic-years', data);
  return response.data;
};

// Update academic year
export const updateAcademicYear = async (id, data) => {
  const response = await api.put(`/academic-years/${id}`, data);
  return response.data;
};

// Activate an academic year
export const activateAcademicYear = async (id) => {
  const response = await api.post(`/academic-years/${id}/activate`);
  return response.data;
};

// Archive an academic year
export const archiveAcademicYear = async (id) => {
  const response = await api.post(`/academic-years/${id}/archive`);
  return response.data;
};

// Delete academic year
export const deleteAcademicYear = async (id) => {
  const response = await api.delete(`/academic-years/${id}`);
  return response.data;
};
