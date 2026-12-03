import api from './axios';

export const getEventAttendanceReport = (eventId) => 
  api.get(`/attendance-report/event/${eventId}`);

export const getOverallAttendanceReport = (period = 'all') => 
  api.get('/attendance-report/overall', { params: { period } });

export const getStudentAttendanceReport = (studentId) => 
  api.get(`/attendance-report/student/${studentId}`);
