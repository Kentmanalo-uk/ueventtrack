import { useState, useEffect } from 'react';
import { useSearchParams } from 'react-router-dom';
import { getOverallAttendanceReport, getEventAttendanceReport } from '../api/attendanceReportApi';
import { getEvents } from '../api/eventApi';
import { getAllAcademicYears, getActiveAcademicYear } from '../api/academicYearApi';
import { toast } from 'react-toastify';
import LoadingSpinner from '../components/LoadingSpinner';

const Download = () => <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" /></svg>;
const CheckCircle = () => <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>;
const Clock = () => <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>;
const XCircle = () => <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>;

const STATUS_COLORS = {
  present: 'bg-green-100 dark:bg-green-900/40 text-green-700 dark:text-green-300',
  late: 'bg-yellow-100 dark:bg-yellow-900/40 text-yellow-700 dark:text-yellow-300',
  absent: 'bg-red-100 dark:bg-red-900/40 text-red-700 dark:text-red-300',
};

const STATUS_ICONS = {
  present: CheckCircle,
  late: Clock,
  absent: XCircle,
};

export default function AttendanceReportPage() {
  const [searchParams, setSearchParams] = useSearchParams();
  const [reportData, setReportData] = useState(null);
  const [events, setEvents] = useState([]);
  const [academicYears, setAcademicYears] = useState([]);
  const [loading, setLoading] = useState(true);
  const [viewMode, setViewMode] = useState('overall');
  const [selectedEvent, setSelectedEvent] = useState('');
  const [selectedAcademicYear, setSelectedAcademicYear] = useState('');
  const [period, setPeriod] = useState('all');
  const [filterStatus, setFilterStatus] = useState('all');
  const [filterCourse, setFilterCourse] = useState('all');
  const [filterYear, setFilterYear] = useState('all');
  const [searchQuery, setSearchQuery] = useState('');

  useEffect(() => {
    const mode = searchParams.get('mode') || 'overall';
    const eventId = searchParams.get('event');
    setViewMode(mode);
    if (eventId) setSelectedEvent(eventId);
    loadAcademicYears();
    loadEvents();
  }, []);

  useEffect(() => {
    loadReport();
  }, [viewMode, selectedEvent, selectedAcademicYear, period]);

  const loadAcademicYears = async () => {
    try {
      const response = await getAllAcademicYears();
      const years = Array.isArray(response) ? response : response.data || [];
      setAcademicYears(years);
      
      console.log('Loaded academic years:', years);
      
      // Don't auto-select active year - let user see all events by default
      // User can manually select academic year if needed
    } catch (error) {
      console.error('Failed to load academic years:', error);
    }
  };

  const loadEvents = async () => {
    try {
      const response = await getEvents();
      const eventList = response.data.data || [];
      console.log('Loaded events:', eventList.length, 'events');
      console.log('Sample event:', eventList[0]);
      setEvents(eventList);
    } catch (error) {
      console.error('Failed to load events:', error);
    }
  };

  const loadReport = async () => {
    try {
      setLoading(true);
      if (viewMode === 'overall') {
        const response = await getOverallAttendanceReport(period);
        console.log('Overall report response:', response.data);
        setReportData(response.data);
      } else if (viewMode === 'event' && selectedEvent) {
        const response = await getEventAttendanceReport(selectedEvent);
        console.log('Event report response:', response.data);
        setReportData(response.data);
      } else {
        setReportData(null);
      }
    } catch (error) {
      toast.error('Failed to load attendance report');
      console.error('Report error:', error);
      setReportData(null);
    } finally {
      setLoading(false);
    }
  };

  const handleDownloadCSV = () => {
    if (!reportData) return;
    
    const currentDate = new Date().toLocaleString('en-US', {
      year: 'numeric',
      month: 'long',
      day: 'numeric',
      hour: '2-digit',
      minute: '2-digit'
    });
    
    let csvContent = '';
    
    if (viewMode === 'overall') {
      // Add header with metadata
      csvContent = `"U-EventTrack Attendance Report"\n`;
      csvContent += `"Report Type:","Overall Summary"\n`;
      csvContent += `"Generated:","${currentDate}"\n`;
      csvContent += `"Period:","${period}"\n`;
      if (selectedAcademicYear) {
        const academicYear = academicYears.find(y => y.id.toString() === selectedAcademicYear);
        csvContent += `"Academic Year:","${academicYear?.year_name || 'N/A'}"\n`;
      }
      csvContent += `\n`;
      
      // Summary statistics
      csvContent += `"Summary Statistics"\n`;
      csvContent += `"Total Events:","${reportData.events?.length || 0}"\n`;
      csvContent += `"Total Students:","${reportData.total_students || 0}"\n`;
      csvContent += `"Present:","${reportData.summary?.present || 0}"\n`;
      csvContent += `"Late:","${reportData.summary?.late || 0}"\n`;
      csvContent += `"Absent:","${reportData.summary?.absent || 0}"\n`;
      csvContent += `"Attendance Rate:","${reportData.summary?.attendance_rate || 0}%"\n`;
      csvContent += `\n`;
      
      // Event details table
      csvContent += `"Event Name","Date","Venue","Present","Late","Absent","Attendance Rate"\n`;
      reportData.events.forEach(event => {
        const eventDate = new Date(event.event_date).toLocaleDateString('en-US', {
          year: 'numeric',
          month: 'short',
          day: 'numeric'
        });
        csvContent += `"${event.event_name}","${eventDate}","${event.venue}",${event.present},${event.late},${event.absent},"${event.attendance_rate}%"\n`;
      });
    } else {
      // Event-specific report
      csvContent = `"U-EventTrack Attendance Report"\n`;
      csvContent += `"Report Type:","Event-Specific Report"\n`;
      csvContent += `"Generated:","${currentDate}"\n`;
      if (reportData.event) {
        csvContent += `"Event Name:","${reportData.event.name}"\n`;
        csvContent += `"Event Date:","${new Date(reportData.event.date).toLocaleDateString('en-US', {
          year: 'numeric',
          month: 'long',
          day: 'numeric'
        })}"\n`;
        csvContent += `"Venue:","${reportData.event.venue || 'N/A'}"\n`;
      }
      csvContent += `\n`;
      
      // Summary statistics
      csvContent += `"Summary Statistics"\n`;
      csvContent += `"Total Students:","${reportData.summary?.total_students || 0}"\n`;
      csvContent += `"Present:","${reportData.summary?.present || 0}"\n`;
      csvContent += `"Late:","${reportData.summary?.late || 0}"\n`;
      csvContent += `"Absent:","${reportData.summary?.absent || 0}"\n`;
      csvContent += `"Attendance Rate:","${reportData.summary?.attendance_rate || 0}%"\n`;
      csvContent += `\n`;
      
      // Student details table
      csvContent += `"Student ID","Last Name","First Name","Course","Year Level","Status","Check In Time","Verification Method"\n`;
      reportData.attendances.forEach(att => {
        const checkInTime = att.check_in_time 
          ? new Date(att.check_in_time).toLocaleString('en-US', {
              year: 'numeric',
              month: 'short',
              day: 'numeric',
              hour: '2-digit',
              minute: '2-digit'
            })
          : 'N/A';
        csvContent += `"${att.student_id}","${att.last_name}","${att.first_name}","${att.course}","${att.year_level}","${att.status}","${checkInTime}","${att.verification_method || 'N/A'}"\n`;
      });
    }
    
    const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    
    // Create filename with date
    const fileDate = new Date().toISOString().split('T')[0]; // YYYY-MM-DD
    const fileName = viewMode === 'overall' 
      ? `Attendance_Report_Overall_${fileDate}.csv`
      : `Attendance_Report_${reportData.event?.name.replace(/[^a-z0-9]/gi, '_')}_${fileDate}.csv`;
    
    a.download = fileName;
    a.click();
    URL.revokeObjectURL(url);
    toast.success('Report downloaded: ' + fileName);
  };

  const getFilteredData = () => {
    if (!reportData) return [];
    
    if (viewMode === 'overall') {
      let filtered = reportData.events || [];
      
      console.log('Filtering events:', {
        totalEvents: filtered.length,
        selectedAcademicYear,
        sampleEvent: filtered[0]
      });
      
      // Filter by academic year (but include events without academic_year_id)
      if (selectedAcademicYear) {
        const beforeFilter = filtered.length;
        filtered = filtered.filter(event => {
          // Include events that match OR events that don't have academic_year_id set
          const matches = !event.academic_year_id || event.academic_year_id.toString() === selectedAcademicYear;
          if (!matches && beforeFilter > 0) {
            console.log('Event filtered out:', {
              event_name: event.event_name,
              event_academic_year_id: event.academic_year_id,
              selected_academic_year: selectedAcademicYear
            });
          }
          return matches;
        });
        console.log('After filtering:', filtered.length, 'events (including events without academic year)');
      }
      
      return filtered;
    }
    
    let filtered = reportData.attendances || [];
    if (filterStatus !== 'all') filtered = filtered.filter(att => att.status === filterStatus);
    if (filterCourse !== 'all') filtered = filtered.filter(att => att.course === filterCourse);
    if (filterYear !== 'all') filtered = filtered.filter(att => att.year_level === parseInt(filterYear));
    if (searchQuery) {
      const query = searchQuery.toLowerCase();
      filtered = filtered.filter(att => 
        att.student_id.toLowerCase().includes(query) ||
        att.first_name.toLowerCase().includes(query) ||
        att.last_name.toLowerCase().includes(query)
      );
    }
    return filtered;
  };

  const getUniqueCourses = () => {
    if (!reportData?.attendances) return [];
    return [...new Set(reportData.attendances.map(att => att.course))].sort();
  };

  const getFilteredEvents = () => {
    if (!selectedAcademicYear) return events;
    return events.filter(event => 
      event.academic_year_id && event.academic_year_id.toString() === selectedAcademicYear
    );
  };

  const filteredData = getFilteredData();
  const filteredEvents = getFilteredEvents();

  return (
    <div>
      {/* Header */}
      <div className="flex justify-between items-center mb-6">
        <div>
          <h1 className="text-2xl font-bold text-gray-900 dark:text-white">Attendance Reports</h1>
          <div className="flex items-center gap-2 mt-1">
            <p className="text-sm text-gray-500 dark:text-gray-400">Detailed attendance tracking with status classification</p>
            {selectedAcademicYear && (
              <>
                <span className="text-gray-400">•</span>
                <span className="text-sm font-medium text-green-600 dark:text-green-400">
                  {academicYears.find(y => y.id.toString() === selectedAcademicYear)?.year_name || 'Unknown Year'}
                </span>
              </>
            )}
          </div>
        </div>
        <button
          onClick={handleDownloadCSV}
          disabled={!reportData}
          className="px-4 py-2.5 bg-green-500 text-white rounded-xl hover:bg-green-600 font-medium text-sm transition shadow-sm disabled:opacity-50 disabled:cursor-not-allowed flex items-center gap-2"
        >
          <Download />
          Download CSV
        </button>
      </div>

      {/* View Mode Toggle */}
      <div className="flex items-center gap-2 mb-4">
        <button
          onClick={() => setViewMode('overall')}
          className={`px-4 py-2 rounded-lg font-medium text-sm transition ${
            viewMode === 'overall'
              ? 'bg-green-500 text-white shadow-sm'
              : 'bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-700'
          }`}
        >
          Overall Summary
        </button>
        <button
          onClick={() => setViewMode('event')}
          className={`px-4 py-2 rounded-lg font-medium text-sm transition ${
            viewMode === 'event'
              ? 'bg-green-500 text-white shadow-sm'
              : 'bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-700'
          }`}
        >
          Event-Specific Report
        </button>
      </div>

      {/* Filters */}
      <div className="flex flex-wrap gap-3 mb-6">
        {/* Academic Year Filter - Always visible */}
        <select
          value={selectedAcademicYear}
          onChange={(e) => setSelectedAcademicYear(e.target.value)}
          className="px-4 py-2.5 border border-green-400 dark:border-gray-700 rounded-xl bg-gray-50 dark:bg-gray-800 text-gray-900 dark:text-gray-200 text-sm focus:ring-2 focus:ring-green-400 focus:border-transparent"
        >
          <option value="">All Academic Years</option>
          {academicYears.map(year => (
            <option key={year.id} value={year.id}>
              {year.year_name} {year.is_active && '(Active)'} {year.is_archived && '(Archived)'}
            </option>
          ))}
        </select>

        {viewMode === 'overall' && (
          <select
            value={period}
            onChange={(e) => setPeriod(e.target.value)}
            className="px-4 py-2.5 border border-green-400 dark:border-gray-700 rounded-xl bg-gray-50 dark:bg-gray-800 text-gray-900 dark:text-gray-200 text-sm focus:ring-2 focus:ring-green-400 focus:border-transparent"
          >
            <option value="all">All Time</option>
            <option value="weekly">This Week</option>
            <option value="monthly">This Month</option>
            <option value="yearly">This Year</option>
          </select>
        )}

        {viewMode === 'event' && (
          <>
            <select
              value={selectedEvent}
              onChange={(e) => setSelectedEvent(e.target.value)}
              className="flex-1 min-w-[200px] px-4 py-2.5 border border-green-400 dark:border-gray-700 rounded-xl bg-gray-50 dark:bg-gray-800 text-gray-900 dark:text-gray-200 text-sm focus:ring-2 focus:ring-green-400 focus:border-transparent"
            >
              <option value="">Select Event...</option>
              {filteredEvents.map(event => (
                <option key={event.id} value={event.id}>
                  {event.event_name} - {new Date(event.event_date).toLocaleDateString()}
                </option>
              ))}
            </select>

            {reportData && (
              <>
                <select
                  value={filterStatus}
                  onChange={(e) => setFilterStatus(e.target.value)}
                  className="px-4 py-2.5 border border-green-400 dark:border-gray-700 rounded-xl bg-gray-50 dark:bg-gray-800 text-gray-900 dark:text-gray-200 text-sm focus:ring-2 focus:ring-green-400 focus:border-transparent"
                >
                  <option value="all">All Status</option>
                  <option value="present">Present</option>
                  <option value="late">Late</option>
                  <option value="absent">Absent</option>
                </select>

                <select
                  value={filterCourse}
                  onChange={(e) => setFilterCourse(e.target.value)}
                  className="px-4 py-2.5 border border-green-400 dark:border-gray-700 rounded-xl bg-gray-50 dark:bg-gray-800 text-gray-900 dark:text-gray-200 text-sm focus:ring-2 focus:ring-green-400 focus:border-transparent"
                >
                  <option value="all">All Courses</option>
                  {getUniqueCourses().map(course => (
                    <option key={course} value={course}>{course}</option>
                  ))}
                </select>

                <select
                  value={filterYear}
                  onChange={(e) => setFilterYear(e.target.value)}
                  className="px-4 py-2.5 border border-green-400 dark:border-gray-700 rounded-xl bg-gray-50 dark:bg-gray-800 text-gray-900 dark:text-gray-200 text-sm focus:ring-2 focus:ring-green-400 focus:border-transparent"
                >
                  <option value="all">All Years</option>
                  <option value="1">1st Year</option>
                  <option value="2">2nd Year</option>
                  <option value="3">3rd Year</option>
                  <option value="4">4th Year</option>
                </select>

                <input
                  type="text"
                  value={searchQuery}
                  onChange={(e) => setSearchQuery(e.target.value)}
                  placeholder="Search student..."
                  className="flex-1 min-w-[200px] px-4 py-2.5 border border-green-400 dark:border-gray-700 rounded-xl bg-gray-50 dark:bg-gray-800 text-gray-900 dark:text-gray-200 text-sm focus:ring-2 focus:ring-green-400 focus:border-transparent placeholder:text-gray-400 dark:placeholder:text-gray-500"
                />
              </>
            )}
          </>
        )}
      </div>

      {/* Summary Cards */}
      {reportData && reportData.summary && (
        <div className="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
          <div className="bg-white dark:bg-gray-900 rounded-xl p-5 shadow-sm border border-green-300 dark:border-gray-800">
            <div className="w-10 h-10 bg-green-100 dark:bg-green-900/30 text-green-600 dark:text-green-400 rounded-lg flex items-center justify-center mb-3">
              <CheckCircle />
            </div>
            <p className="text-3xl font-bold text-gray-900 dark:text-white">{reportData.summary.present}</p>
            <p className="text-sm text-gray-500 dark:text-gray-400 mt-1">Present</p>
          </div>
          <div className="bg-white dark:bg-gray-900 rounded-xl p-5 shadow-sm border border-green-300 dark:border-gray-800">
            <div className="w-10 h-10 bg-yellow-100 dark:bg-yellow-900/30 text-yellow-600 dark:text-yellow-400 rounded-lg flex items-center justify-center mb-3">
              <Clock />
            </div>
            <p className="text-3xl font-bold text-gray-900 dark:text-white">{reportData.summary.late}</p>
            <p className="text-sm text-gray-500 dark:text-gray-400 mt-1">Late</p>
          </div>
          <div className="bg-white dark:bg-gray-900 rounded-xl p-5 shadow-sm border border-green-300 dark:border-gray-800">
            <div className="w-10 h-10 bg-red-100 dark:bg-red-900/30 text-red-600 dark:text-red-400 rounded-lg flex items-center justify-center mb-3">
              <XCircle />
            </div>
            <p className="text-3xl font-bold text-gray-900 dark:text-white">{reportData.summary.absent}</p>
            <p className="text-sm text-gray-500 dark:text-gray-400 mt-1">Absent</p>
          </div>
          <div className="bg-white dark:bg-gray-900 rounded-xl p-5 shadow-sm border border-green-300 dark:border-gray-800">
            <div className="w-10 h-10 bg-green-100 dark:bg-green-900/30 text-green-600 dark:text-green-400 rounded-lg flex items-center justify-center mb-3">
              <svg className="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" /></svg>
            </div>
            <p className="text-3xl font-bold text-gray-900 dark:text-white">{reportData.summary.attendance_rate}%</p>
            <p className="text-sm text-gray-500 dark:text-gray-400 mt-1">Attendance Rate</p>
          </div>
        </div>
      )}

      {/* Data Table */}
      {loading ? <LoadingSpinner /> : !reportData ? (
        <div className="bg-white dark:bg-gray-900 rounded-xl shadow-sm border border-green-300 dark:border-gray-800 p-12 text-center">
          <p className="text-gray-500 dark:text-gray-400">
            {viewMode === 'event' ? 'Select an event to view the report' : 'No data available'}
          </p>
        </div>
      ) : (
        <div className="bg-white dark:bg-gray-900 rounded-xl shadow-sm border border-green-300 dark:border-gray-800 overflow-hidden">
          <table className="min-w-full text-sm">
            <thead className="bg-green-50 dark:bg-gray-800">
              <tr>
                {viewMode === 'overall' ? (
                  <>
                    <th className="px-4 py-3 text-left text-gray-700 dark:text-gray-300">Event</th>
                    <th className="px-4 py-3 text-left text-gray-700 dark:text-gray-300">Date</th>
                    <th className="px-4 py-3 text-left text-gray-700 dark:text-gray-300">Venue</th>
                    <th className="px-4 py-3 text-center text-gray-700 dark:text-gray-300">Present</th>
                    <th className="px-4 py-3 text-center text-gray-700 dark:text-gray-300">Late</th>
                    <th className="px-4 py-3 text-center text-gray-700 dark:text-gray-300">Absent</th>
                    <th className="px-4 py-3 text-center text-gray-700 dark:text-gray-300">Rate</th>
                  </>
                ) : (
                  <>
                    <th className="px-4 py-3 text-left text-gray-700 dark:text-gray-300">Student ID</th>
                    <th className="px-4 py-3 text-left text-gray-700 dark:text-gray-300">Name</th>
                    <th className="px-4 py-3 text-left text-gray-700 dark:text-gray-300">Course</th>
                    <th className="px-4 py-3 text-center text-gray-700 dark:text-gray-300">Year</th>
                    <th className="px-4 py-3 text-center text-gray-700 dark:text-gray-300">Status</th>
                    <th className="px-4 py-3 text-left text-gray-700 dark:text-gray-300">Check In</th>
                    <th className="px-4 py-3 text-left text-gray-700 dark:text-gray-300">Method</th>
                  </>
                )}
              </tr>
            </thead>
            <tbody className="divide-y divide-gray-100 dark:divide-gray-800">
              {filteredData.map((item, index) => (
                <tr key={index} className="hover:bg-green-50 dark:hover:bg-gray-800">
                  {viewMode === 'overall' ? (
                    <>
                      <td className="px-4 py-3 font-medium text-gray-900 dark:text-white">{item.event_name}</td>
                      <td className="px-4 py-3 text-gray-600 dark:text-gray-300">
                        {new Date(item.event_date).toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' })}
                      </td>
                      <td className="px-4 py-3 text-gray-600 dark:text-gray-300">{item.venue}</td>
                      <td className="px-4 py-3 text-center font-semibold text-green-600 dark:text-green-400">{item.present}</td>
                      <td className="px-4 py-3 text-center font-semibold text-yellow-600 dark:text-yellow-400">{item.late}</td>
                      <td className="px-4 py-3 text-center font-semibold text-red-600 dark:text-red-400">{item.absent}</td>
                      <td className="px-4 py-3 text-center font-bold text-gray-900 dark:text-white">
                        {item.attendance_rate}%
                      </td>
                    </>
                  ) : (
                    <>
                      <td className="px-4 py-3 font-medium text-gray-900 dark:text-white">{item.student_id}</td>
                      <td className="px-4 py-3 text-gray-900 dark:text-white">
                        {item.last_name}, {item.first_name}
                      </td>
                      <td className="px-4 py-3 text-gray-600 dark:text-gray-300">{item.course}</td>
                      <td className="px-4 py-3 text-center text-gray-600 dark:text-gray-300">{item.year_level}</td>
                      <td className="px-4 py-3 text-center">
                        <span className={`px-2 py-1 rounded text-xs inline-flex items-center gap-1 ${STATUS_COLORS[item.status]}`}>
                          {STATUS_ICONS[item.status] && STATUS_ICONS[item.status]()}
                          {item.status.charAt(0).toUpperCase() + item.status.slice(1)}
                        </span>
                      </td>
                      <td className="px-4 py-3 text-gray-600 dark:text-gray-300">
                        {item.check_in_time ? new Date(item.check_in_time).toLocaleTimeString() : '-'}
                      </td>
                      <td className="px-4 py-3 text-gray-600 dark:text-gray-300">
                        {item.verification_method ? item.verification_method.charAt(0).toUpperCase() + item.verification_method.slice(1) : '-'}
                      </td>
                    </>
                  )}
                </tr>
              ))}
              {filteredData.length === 0 && (
                <tr>
                  <td colSpan={viewMode === 'overall' ? 7 : 7} className="px-4 py-8 text-center text-gray-500 dark:text-gray-400">
                    No records found
                  </td>
                </tr>
              )}
            </tbody>
          </table>
        </div>
      )}
    </div>
  );
}
