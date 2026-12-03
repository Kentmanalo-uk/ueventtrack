import { useState, useEffect } from 'react';
import Modal from './Modal';
import { getEvent } from '../api/eventApi';

export default function EventViewModal({ eventId, open, onClose, onEdit }) {
  const [data, setData] = useState(null);
  const [loading, setLoading] = useState(false);

  const formatTime = (timeString) => {
    if (!timeString) return '';
    const [hours, minutes] = timeString.split(':');
    const hour = parseInt(hours);
    const ampm = hour >= 12 ? 'PM' : 'AM';
    const displayHour = hour % 12 || 12;
    return `${displayHour}:${minutes} ${ampm}`;
  };

  const formatDate = (dateString) => {
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' });
  };

  useEffect(() => {
    if (open && eventId) {
      setLoading(true);
      setData(null);
      fetchEventData();
    }
  }, [open, eventId]);

  const fetchEventData = async () => {
    try {
      const res = await getEvent(eventId);
      setData(res.data);
    } catch (error) {
      console.error('Failed to fetch event:', error);
    } finally {
      setLoading(false);
    }
  };

  const statusColors = {
    upcoming: 'bg-green-100 text-green-700',
    ongoing: 'bg-green-100 text-green-700',
    completed: 'bg-gray-100 text-gray-700',
    cancelled: 'bg-red-100 text-red-700',
  };

  const event = data?.event;
  const attendanceCounts = data?.attendanceCounts;

  return (
    <Modal open={open} onClose={onClose} maxWidth="max-w-4xl">
      <div className="p-6">
        <div className="flex justify-between items-start mb-6">
          <div>
            <h2 className="text-xl font-bold text-gray-900 dark:text-white">{event ? event.event_name : 'Event Details'}</h2>
            <p className="text-sm text-gray-500 dark:text-gray-400">Event Profile</p>
          </div>
          {event && (
            <button
              onClick={onEdit}
              className="px-4 py-2 bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-200 text-sm rounded-xl hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors"
            >
              Edit
            </button>
          )}
        </div>

        {loading ? (
          <div className="py-16 text-center text-gray-400 dark:text-gray-500">Loading...</div>
        ) : event ? (
          <>
            <div className="grid grid-cols-1 lg:grid-cols-2 gap-4 mb-6">
              {/* Event details */}
              <div className="bg-green-50/50 dark:bg-green-900/10 p-5 rounded-lg">
                <h3 className="text-xs font-semibold text-gray-600 dark:text-gray-400 mb-4 uppercase tracking-wider">DETAILS</h3>
                <dl className="space-y-3 text-sm">
                  <div>
                    <dt className="text-gray-500 dark:text-gray-400 text-xs mb-0.5">Date</dt>
                    <dd className="font-semibold text-gray-900 dark:text-gray-100">{formatDate(event.event_date)}</dd>
                  </div>
                  <div>
                    <dt className="text-gray-500 dark:text-gray-400 text-xs mb-0.5">Time</dt>
                    <dd className="font-semibold text-gray-900 dark:text-gray-100">{formatTime(event.start_time)} – {formatTime(event.end_time)}</dd>
                  </div>
                  <div>
                    <dt className="text-gray-500 dark:text-gray-400 text-xs mb-0.5">Venue</dt>
                    <dd className="font-semibold text-gray-900 dark:text-gray-100">{event.venue}</dd>
                  </div>
                  {event.program && (
                    <div>
                      <dt className="text-gray-500 dark:text-gray-400 text-xs mb-0.5">Program</dt>
                      <dd className="font-semibold text-gray-900 dark:text-gray-100">{event.program}</dd>
                    </div>
                  )}
                  <div>
                    <dt className="text-gray-500 dark:text-gray-400 text-xs mb-0.5">Status</dt>
                    <dd>
                      <span className={`px-2.5 py-1 rounded text-xs font-medium ${statusColors[event.status]}`}>
                        {event.status}
                      </span>
                    </dd>
                  </div>
                  {event.description && (
                    <div>
                      <dt className="text-gray-500 dark:text-gray-400 text-xs mb-0.5">Description</dt>
                      <dd className="text-gray-700 dark:text-gray-300 text-sm leading-relaxed">{event.description}</dd>
                    </div>
                  )}
                  <div>
                    <dt className="text-gray-500 dark:text-gray-400 text-xs mb-0.5">Organizer</dt>
                    <dd className="font-semibold text-gray-900 dark:text-gray-100">{event.organizer?.name}</dd>
                  </div>
                </dl>
              </div>

              {/* Attendance summary */}
              <div className="bg-green-50/50 dark:bg-green-900/10 p-5 rounded-lg">
                <h3 className="text-xs font-semibold text-gray-600 dark:text-gray-400 mb-4 uppercase tracking-wider">ATTENDANCE SUMMARY</h3>
                <div className="space-y-4">
                  <div className="flex justify-between items-center">
                    <span className="text-gray-600 dark:text-gray-400 text-sm">Total</span>
                    <span className="font-bold text-gray-900 dark:text-white text-2xl">{attendanceCounts?.total || 0}</span>
                  </div>
                  <div className="flex justify-between items-center">
                    <span className="text-gray-600 dark:text-gray-400 text-sm">Present</span>
                    <span className="font-bold text-green-600 dark:text-green-400 text-2xl">{attendanceCounts?.present || 0}</span>
                  </div>
                  <div className="flex justify-between items-center">
                    <span className="text-gray-600 dark:text-gray-400 text-sm">Late</span>
                    <span className="font-bold text-yellow-600 dark:text-yellow-400 text-2xl">{attendanceCounts?.late || 0}</span>
                  </div>
                </div>
              </div>
            </div>

            {/* Program Distribution */}
            {event.attendances?.length > 0 && (
              <div className="mb-6">
                <h3 className="text-xs font-semibold text-gray-600 dark:text-gray-400 mb-3 uppercase tracking-wider">PROGRAM DISTRIBUTION</h3>
                <div className="bg-white dark:bg-gray-800 p-5 rounded-lg border border-gray-200 dark:border-gray-700">
                  <div className="grid grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-4">
                    {(() => {
                      // Calculate program distribution
                      const programCounts = event.attendances.reduce((acc, a) => {
                        const program = a.student?.course?.toUpperCase() || 'Unknown';
                        acc[program] = (acc[program] || 0) + 1;
                        return acc;
                      }, {});
                      
                      return Object.entries(programCounts)
                        .sort(([, a], [, b]) => b - a)
                        .map(([program, count]) => (
                          <div key={program} className="text-center">
                            <div className="text-xs font-medium text-gray-600 dark:text-gray-400 mb-2">{program}</div>
                            <div className="text-3xl font-bold text-blue-600 dark:text-blue-400">{count}</div>
                            <div className="text-xs text-gray-500 dark:text-gray-400 mt-1">
                              {((count / event.attendances.length) * 100).toFixed(0)}%
                            </div>
                          </div>
                        ));
                    })()}
                  </div>
                </div>
              </div>
            )}

            {/* Attendees */}
            <h3 className="text-xs font-semibold text-gray-600 dark:text-gray-400 mb-3 uppercase tracking-wider">ATTENDEES</h3>
            <div className="bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 overflow-hidden">
              <table className="min-w-full text-sm">
                <thead className="bg-gray-50 dark:bg-gray-700/50">
                  <tr>
                    <th className="px-4 py-3 text-left text-xs font-medium text-gray-600 dark:text-gray-300">Student ID</th>
                    <th className="px-4 py-3 text-left text-xs font-medium text-gray-600 dark:text-gray-300">Name</th>
                    <th className="px-4 py-3 text-left text-xs font-medium text-gray-600 dark:text-gray-300">Program</th>
                    <th className="px-4 py-3 text-left text-xs font-medium text-gray-600 dark:text-gray-300">Year Level</th>
                    <th className="px-4 py-3 text-left text-xs font-medium text-gray-600 dark:text-gray-300">Check-in Time</th>
                    <th className="px-4 py-3 text-left text-xs font-medium text-gray-600 dark:text-gray-300">Status</th>
                    <th className="px-4 py-3 text-left text-xs font-medium text-gray-600 dark:text-gray-300">Method</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-gray-100 dark:divide-gray-700">
                  {event.attendances?.map(a => (
                    <tr key={a.id} className="hover:bg-gray-50 dark:hover:bg-gray-700/30 transition-colors">
                      <td className="px-4 py-3 text-gray-900 dark:text-gray-100 font-medium">{a.student?.student_id}</td>
                      <td className="px-4 py-3 text-gray-900 dark:text-gray-100">{a.student?.first_name} {a.student?.last_name}</td>
                      <td className="px-4 py-3">
                        <span className="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 dark:bg-blue-900/40 text-blue-700 dark:text-blue-300">
                          {a.student?.course?.toUpperCase() || 'N/A'}
                        </span>
                      </td>
                      <td className="px-4 py-3 text-gray-900 dark:text-gray-100">{a.student?.year_level || 'N/A'}</td>
                      <td className="px-4 py-3 text-gray-600 dark:text-gray-400">{new Date(a.check_in_time).toLocaleString()}</td>
                      <td className="px-4 py-3">
                        <span className={`inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ${
                          a.status === 'present' 
                            ? 'bg-green-100 dark:bg-green-900/40 text-green-700 dark:text-green-300' 
                            : 'bg-yellow-100 dark:bg-yellow-900/40 text-yellow-700 dark:text-yellow-300'
                        }`}>
                          {a.status}
                        </span>
                      </td>
                      <td className="px-4 py-3 text-gray-600 dark:text-gray-400 capitalize">{a.verification_method}</td>
                    </tr>
                  ))}
                  {!event.attendances?.length && (
                    <tr>
                      <td colSpan={7} className="px-4 py-8 text-center text-gray-400 dark:text-gray-500">No attendees yet.</td>
                    </tr>
                  )}
                </tbody>
              </table>
            </div>
          </>
        ) : null}
      </div>
    </Modal>
  );
}
