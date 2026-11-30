import { useState, useEffect } from 'react';
import api from '../api/axios';

export default function AnnouncementBanner() {
  const [upcomingEvents, setUpcomingEvents] = useState([]);
  const [isVisible, setIsVisible] = useState(true);

  // Fetch upcoming events
  const fetchUpcomingEvents = async () => {
    try {
      const response = await api.get('/events/public');
      
      // Filter events to only include today and future events
      const now = new Date();
      const today = new Date(now.getFullYear(), now.getMonth(), now.getDate());
      
      const filtered = response.data.data?.filter(event => {
        const eventDate = new Date(event.event_date);
        const eventDay = new Date(eventDate.getFullYear(), eventDate.getMonth(), eventDate.getDate());
        
        // Include if event is today or in the future
        if (eventDay > today) return true;
        if (eventDay < today) return false;
        
        // For today's events, check if it hasn't ended yet
        if (event.end_time) {
          const currentTime = now.toTimeString().split(' ')[0];
          return currentTime < event.end_time;
        }
        
        return true;
      }) || [];
      
      setUpcomingEvents(filtered);
      
      // Hide banner if no upcoming events
      if (filtered.length === 0) {
        setIsVisible(false);
      } else {
        setIsVisible(true);
      }
    } catch (error) {
      console.error('Error fetching upcoming events:', error);
      setUpcomingEvents([]);
      setIsVisible(false);
    }
  };

  useEffect(() => {
    fetchUpcomingEvents();
    
    // Refresh every minute to check if events have ended
    const interval = setInterval(fetchUpcomingEvents, 60000);
    
    return () => clearInterval(interval);
  }, []);

  // Don't render if no events or manually hidden
  if (!isVisible || upcomingEvents.length === 0) return null;

  const formatDate = (dateString) => {
    const date = new Date(dateString);
    const today = new Date();
    const tomorrow = new Date(today);
    tomorrow.setDate(tomorrow.getDate() + 1);
    
    const isToday = date.toDateString() === today.toDateString();
    const isTomorrow = date.toDateString() === tomorrow.toDateString();
    
    if (isToday) return 'Today';
    if (isTomorrow) return 'Tomorrow';
    
    return date.toLocaleDateString('en-US', { 
      month: 'short', 
      day: 'numeric',
      year: date.getFullYear() !== today.getFullYear() ? 'numeric' : undefined
    });
  };

  const formatTime = (timeString) => {
    if (!timeString) return '';
    const [hours, minutes] = timeString.split(':');
    const hour = parseInt(hours);
    const ampm = hour >= 12 ? 'PM' : 'AM';
    const displayHour = hour % 12 || 12;
    return `${displayHour}:${minutes} ${ampm}`;
  };

  return (
    <div className="relative">
      {/* Main Banner Container */}
      <div className="relative overflow-hidden rounded-2xl bg-gradient-to-r from-green-600 to-emerald-600 dark:from-green-700 dark:to-emerald-700 shadow-xl border border-green-700/50 dark:border-green-600/50">
        {/* Decorative elements */}
        <div className="absolute top-0 right-0 w-64 h-64 bg-white/5 rounded-full -mr-32 -mt-32" />
        <div className="absolute bottom-0 left-0 w-48 h-48 bg-white/5 rounded-full -ml-24 -mb-24" />
        
        {/* Subtle pattern overlay */}
        <div className="absolute inset-0 opacity-10" style={{
          backgroundImage: 'radial-gradient(circle at 2px 2px, white 1px, transparent 0)',
          backgroundSize: '24px 24px'
        }} />
        
        {/* Scrolling ticker container */}
        <div className="relative py-4 md:py-5">
          <div className="flex flex-col md:flex-row items-start md:items-center gap-3 md:gap-4 px-4 md:px-6">
            {/* Fixed icon and badge - horizontal on mobile */}
            <div className="flex items-center gap-3 w-full md:w-auto flex-shrink-0">
              {/* Icon */}
              <div className="flex-shrink-0 relative">
                <div className="absolute inset-0 bg-white/20 rounded-xl blur-md" />
                <div className="relative w-10 h-10 md:w-12 md:h-12 bg-white/95 rounded-xl flex items-center justify-center shadow-lg">
                  <svg className="w-6 h-6 md:w-7 md:h-7 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                  </svg>
                </div>
              </div>

              {/* Badge */}
              <span className="inline-flex items-center px-2.5 py-1 md:px-3 rounded-lg text-xs font-semibold bg-white/95 text-green-700 shadow-sm backdrop-blur-sm">
                Upcoming Events
              </span>
            </div>

            {/* Scrolling content */}
            <div className="flex-1 overflow-hidden w-full">
              <div className="ticker-wrapper">
                <style>{`
                  @keyframes ticker {
                    0% { transform: translateX(0); }
                    100% { transform: translateX(-50%); }
                  }
                  .ticker-content {
                    display: inline-flex;
                    animation: ticker 40s linear infinite;
                    white-space: nowrap;
                  }
                  .ticker-content:hover {
                    animation-play-state: paused;
                  }
                  @media (max-width: 768px) {
                    .ticker-content {
                      animation: ticker 25s linear infinite;
                    }
                  }
                `}</style>
                
                <div className="ticker-content">
                  {/* Duplicate events for seamless loop */}
                  {[...upcomingEvents, ...upcomingEvents].map((event, idx) => (
                    <div key={idx} className="inline-flex items-center gap-2.5 md:gap-4 mr-8 md:mr-12">
                      {/* Event name */}
                      <span className="text-sm md:text-lg font-bold text-white drop-shadow-sm">
                        {event.event_name}
                      </span>

                      {/* Separator dot */}
                      <span className="w-1 h-1 md:w-1.5 md:h-1.5 rounded-full bg-white/60 flex-shrink-0"></span>

                      {/* Date */}
                      <div className="inline-flex items-center gap-1 md:gap-1.5 bg-white/10 backdrop-blur-sm px-2 py-0.5 md:px-2.5 md:py-1 rounded-md">
                        <svg className="w-3 h-3 md:w-3.5 md:h-3.5 text-white/95 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                          <path fillRule="evenodd" d="M6 2a1 1 0 00-1 1v1H4a2 2 0 00-2 2v10a2 2 0 002 2h12a2 2 0 002-2V6a2 2 0 00-2-2h-1V3a1 1 0 10-2 0v1H7V3a1 1 0 00-1-1zm0 5a1 1 0 000 2h8a1 1 0 100-2H6z" clipRule="evenodd" />
                        </svg>
                        <span className="text-xs md:text-sm font-semibold text-white/95 whitespace-nowrap">{formatDate(event.event_date)}</span>
                      </div>

                      {/* Time */}
                      {event.start_time && (
                        <>
                          <span className="w-1 h-1 md:w-1.5 md:h-1.5 rounded-full bg-white/60 flex-shrink-0"></span>
                          <div className="inline-flex items-center gap-1 md:gap-1.5 bg-white/10 backdrop-blur-sm px-2 py-0.5 md:px-2.5 md:py-1 rounded-md">
                            <svg className="w-3 h-3 md:w-3.5 md:h-3.5 text-white/95 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                              <path fillRule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-12a1 1 0 10-2 0v4a1 1 0 00.293.707l2.828 2.829a1 1 0 101.415-1.415L11 9.586V6z" clipRule="evenodd" />
                            </svg>
                            <span className="text-xs md:text-sm font-semibold text-white/95 whitespace-nowrap">
                              {formatTime(event.start_time)}
                              {event.end_time && ` - ${formatTime(event.end_time)}`}
                            </span>
                          </div>
                        </>
                      )}

                      {/* Venue */}
                      {event.venue && (
                        <>
                          <span className="w-1 h-1 md:w-1.5 md:h-1.5 rounded-full bg-white/60 flex-shrink-0"></span>
                          <div className="inline-flex items-center gap-1 md:gap-1.5 bg-white/10 backdrop-blur-sm px-2 py-0.5 md:px-2.5 md:py-1 rounded-md">
                            <svg className="w-3 h-3 md:w-3.5 md:h-3.5 text-white/95 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                              <path fillRule="evenodd" d="M5.05 4.05a7 7 0 119.9 9.9L10 18.9l-4.95-4.95a7 7 0 010-9.9zM10 11a2 2 0 100-4 2 2 0 000 4z" clipRule="evenodd" />
                            </svg>
                            <span className="text-xs md:text-sm font-semibold text-white/95 whitespace-nowrap">{event.venue}</span>
                          </div>
                        </>
                      )}

                      {/* Separator bar */}
                      <span className="w-px h-5 md:h-6 bg-white/30 mx-1 md:mx-2 flex-shrink-0"></span>
                    </div>
                  ))}
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  );
}
