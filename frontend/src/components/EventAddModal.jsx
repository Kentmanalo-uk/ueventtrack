import { useState } from 'react';
import { createEvent } from '../api/eventApi';
import { toast } from 'react-toastify';
import Modal from './Modal';

export default function EventAddModal({ open, onClose, onCreated }) {
  const [form, setForm] = useState({
    event_name: '', description: '', program: '', event_date: '', start_time: '', end_time: '',
    event_type: 'full_day', check_in_start: '', check_in_end: '',
    venue: '', venue_lat: '', venue_lng: '', venue_radius: 200,
    require_location: false,
  });
  const [loading, setLoading] = useState(false);

  const handleSubmit = async (e) => {
    e.preventDefault();
    setLoading(true);
    try {
      const data = {
        ...form,
        venue_lat: form.venue_lat ? parseFloat(form.venue_lat) : null,
        venue_lng: form.venue_lng ? parseFloat(form.venue_lng) : null,
        // For full day events, don't send check-in times
        check_in_start: form.event_type === 'full_day' ? null : (form.check_in_start || null),
        check_in_end: form.event_type === 'full_day' ? null : (form.check_in_end || null),
      };
      await createEvent(data);
      toast.success('Event created successfully.');
      setTimeout(() => {
        onClose();
        setForm({ event_name: '', description: '', program: '', event_date: '', start_time: '', end_time: '', event_type: 'full_day', check_in_start: '', check_in_end: '', venue: '', venue_lat: '', venue_lng: '', venue_radius: 200, require_location: false });
        onCreated?.();
      }, 600);
    } catch (err) {
      const msg = err.response?.data?.errors
        ? Object.values(err.response.data.errors).flat().join(' ')
        : err.response?.data?.message || 'Failed to create event.';
      toast.error(msg);
    } finally {
      setLoading(false);
    }
  };

  const set = (key, val) => setForm(f => ({ ...f, [key]: val }));

  return (
    <Modal open={open} onClose={onClose} maxWidth="max-w-2xl">
      <div className="p-8">
        <div className="mb-6">
          <h2 className="text-2xl font-bold text-gray-900 dark:text-white">Create Event</h2>
          <p className="text-sm text-gray-500 dark:text-gray-400 mt-1">Set up a new USG event</p>
        </div>
        <form onSubmit={handleSubmit} className="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div className="md:col-span-2">
            <label className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Event Name</label>
            <input type="text" required value={form.event_name} onChange={e => set('event_name', e.target.value)}
              className="w-full px-4 py-2.5 border border-green-400 dark:border-green-600 rounded-xl bg-gray-50 dark:bg-gray-800 text-gray-900 dark:text-white text-sm focus:ring-2 focus:ring-green-400 focus:border-transparent placeholder:text-gray-400 dark:placeholder:text-gray-500" />
          </div>
          <div className="md:col-span-2">
            <label className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Description</label>
            <textarea value={form.description} onChange={e => set('description', e.target.value)}
              className="w-full px-4 py-2.5 border border-green-400 dark:border-green-600 rounded-xl bg-gray-50 dark:bg-gray-800 text-gray-900 dark:text-white text-sm focus:ring-2 focus:ring-green-400 focus:border-transparent placeholder:text-gray-400 dark:placeholder:text-gray-500" rows="3" />
          </div>
          <div className="md:col-span-2">
            <label className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Program</label>
            <select required value={form.program} onChange={e => set('program', e.target.value)}
              className="w-full px-4 py-2.5 border border-green-400 dark:border-green-600 rounded-xl bg-gray-50 dark:bg-gray-800 text-gray-900 dark:text-white text-sm focus:ring-2 focus:ring-green-400 focus:border-transparent placeholder:text-gray-400 dark:placeholder:text-gray-500">
              <option value="">Select Program</option>
              <option value="BSIT">BSIT - Bachelor of Science in Information Technology</option>
              <option value="BSCpE">BSCpE - Bachelor of Science in Computer Engineering</option>
              <option value="BSHM">BSHM - Bachelor of Science in Hospitality Management</option>
              <option value="BSPolSci">BSPolSci - Bachelor of Science in Political Science</option>
              <option value="BSCrim">BSCrim - Bachelor of Science in Criminology</option>
              <option value="BSEd">BSEd - Bachelor of Science in Education</option>
              <option value="BSTM">BSTM - Bachelor of Science in Tourism Management</option>
              <option value="BSEntrep">BSEntrep - Bachelor of Science in Entrepreneurship</option>
              <option value="BSFI">BSFI - Bachelor of Science in Finance</option>
              <option value="All Programs">All Programs</option>
            </select>
          </div>
          <div>
            <label className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Date</label>
            <input type="date" required value={form.event_date} onChange={e => set('event_date', e.target.value)}
              className="w-full px-4 py-2.5 border border-green-400 dark:border-green-600 rounded-xl bg-gray-50 dark:bg-gray-800 text-gray-900 dark:text-white text-sm focus:ring-2 focus:ring-green-400 focus:border-transparent placeholder:text-gray-400 dark:placeholder:text-gray-500" />
          </div>
          <div>
            <label className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Venue</label>
            <select required value={form.venue} onChange={e => set('venue', e.target.value)}
              className="w-full px-4 py-2.5 border border-green-400 dark:border-green-600 rounded-xl bg-gray-50 dark:bg-gray-800 text-gray-900 dark:text-white text-sm focus:ring-2 focus:ring-green-400 focus:border-transparent placeholder:text-gray-400 dark:placeholder:text-gray-500">
              <option value="">Select Venue</option>
              <option value="Main Gymnasium">Main Gymnasium</option>
              <option value="IT Building">IT Building</option>
              <option value="Front of Oval">Front of Oval</option>
              <option value="Student Activity Center">Student Activity Center</option>
              <option value="Lecture Hall">Lecture Hall</option>
              <option value="Auditorium">Auditorium</option>
            </select>
          </div>
          <div>
            <label className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Event Type</label>
            <select required value={form.event_type} onChange={e => set('event_type', e.target.value)}
              className="w-full px-4 py-2.5 border border-green-400 dark:border-green-600 rounded-xl bg-gray-50 dark:bg-gray-800 text-gray-900 dark:text-white text-sm focus:ring-2 focus:ring-green-400 focus:border-transparent placeholder:text-gray-400 dark:placeholder:text-gray-500">
              <option value="full_day">Full Day</option>
              <option value="morning_only">Morning Only</option>
              <option value="afternoon_only">Afternoon Only</option>
            </select>
          </div>
          <div>
            <label className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Start Time</label>
            <input type="time" required value={form.start_time} onChange={e => set('start_time', e.target.value)}
              className="w-full px-4 py-2.5 border border-green-400 dark:border-green-600 rounded-xl bg-gray-50 dark:bg-gray-800 text-gray-900 dark:text-white text-sm focus:ring-2 focus:ring-green-400 focus:border-transparent placeholder:text-gray-400 dark:placeholder:text-gray-500" />
          </div>
          <div>
            <label className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">End Time</label>
            <input type="time" required value={form.end_time} onChange={e => set('end_time', e.target.value)}
              className="w-full px-4 py-2.5 border border-green-400 dark:border-green-600 rounded-xl bg-gray-50 dark:bg-gray-800 text-gray-900 dark:text-white text-sm focus:ring-2 focus:ring-green-400 focus:border-transparent placeholder:text-gray-400 dark:placeholder:text-gray-500" />
          </div>
          
          {/* Check-in Window (Optional - for half-day events) */}
          {form.event_type !== 'full_day' && (
            <>
              <div>
                <label className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Check-in Start Time</label>
                <input type="time" value={form.check_in_start} onChange={e => set('check_in_start', e.target.value)}
                  className="w-full px-4 py-2.5 border border-green-400 dark:border-green-600 rounded-xl bg-gray-50 dark:bg-gray-800 text-gray-900 dark:text-white text-sm focus:ring-2 focus:ring-green-400 focus:border-transparent placeholder:text-gray-400 dark:placeholder:text-gray-500" 
                  placeholder="When check-in opens" />
                <p className="text-xs text-gray-500 dark:text-gray-400 mt-1">Students can only check in within this window</p>
              </div>
              <div>
                <label className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Check-in End Time</label>
                <input type="time" value={form.check_in_end} onChange={e => set('check_in_end', e.target.value)}
                  className="w-full px-4 py-2.5 border border-green-400 dark:border-green-600 rounded-xl bg-gray-50 dark:bg-gray-800 text-gray-900 dark:text-white text-sm focus:ring-2 focus:ring-green-400 focus:border-transparent placeholder:text-gray-400 dark:placeholder:text-gray-500" 
                  placeholder="When check-in closes" />
                <p className="text-xs text-gray-500 dark:text-gray-400 mt-1">Check-ins after this time will be rejected</p>
              </div>
            </>
          )}
          
          <div>
            <label className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Venue Latitude (Optional)</label>
            <input type="text" value={form.venue_lat} onChange={e => set('venue_lat', e.target.value)}
              className="w-full px-4 py-2.5 border border-green-400 dark:border-green-600 rounded-xl bg-gray-50 dark:bg-gray-800 text-gray-900 dark:text-white text-sm focus:ring-2 focus:ring-green-400 focus:border-transparent placeholder:text-gray-400 dark:placeholder:text-gray-500" placeholder="e.g. 14.5995" />
          </div>
          <div>
            <label className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Venue Longitude (Optional)</label>
            <input type="text" value={form.venue_lng} onChange={e => set('venue_lng', e.target.value)}
              className="w-full px-4 py-2.5 border border-green-400 dark:border-green-600 rounded-xl bg-gray-50 dark:bg-gray-800 text-gray-900 dark:text-white text-sm focus:ring-2 focus:ring-green-400 focus:border-transparent placeholder:text-gray-400 dark:placeholder:text-gray-500" placeholder="e.g. 120.9842" />
          </div>
          <div className="md:col-span-2">
            <label className="flex items-center gap-2 cursor-pointer">
              <input 
                type="checkbox" 
                checked={form.require_location} 
                onChange={e => set('require_location', e.target.checked)}
                className="w-4 h-4 text-green-600 bg-gray-100 border-gray-300 rounded focus:ring-green-500 dark:focus:ring-green-600 dark:ring-offset-gray-800 focus:ring-2 dark:bg-gray-700 dark:border-gray-600"
              />
              <span className="text-sm font-medium text-gray-700 dark:text-gray-300">
                Require GPS location verification (Students must be at venue to check in)
              </span>
            </label>
            <p className="text-xs text-gray-500 dark:text-gray-400 mt-1 ml-6">
              When enabled, students can only check in if they are within the venue radius
            </p>
          </div>
          <div className="md:col-span-2 flex gap-2 pt-2">
            <button type="submit" disabled={loading}
              className="px-6 py-2.5 bg-green-500 text-white rounded-xl font-semibold hover:bg-green-600 disabled:opacity-50 transition text-sm">
              {loading ? 'Creating...' : 'Create Event'}
            </button>
            <button type="button" onClick={onClose}
              className="px-6 py-2.5 bg-gray-100 dark:bg-gray-700 text-gray-800 dark:text-gray-200 rounded-xl hover:bg-gray-200 dark:hover:bg-gray-600 text-sm font-medium transition">
              Cancel
            </button>
          </div>
        </form>
      </div>
    </Modal>
  );
}






