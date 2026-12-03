import { useState, useEffect } from 'react';
import { useTheme } from '../context/ThemeContext';
import { useAuth } from '../context/AuthContext';
import { toast } from 'react-toastify';
import api from '../api/axios';
import Modal from './Modal';

export default function SettingsModal({ open, onClose }) {
  const { darkMode, toggleDarkMode } = useTheme();
  const { user } = useAuth();
  const [activeTab, setActiveTab] = useState('appearance');
  const [fontSize, setFontSize] = useState(() => {
    const saved = localStorage.getItem('fontSize');
    return saved ? parseFloat(saved) : 1;
  });
  const [density, setDensity] = useState(() => {
    const saved = localStorage.getItem('tableDensity');
    return saved || 'comfortable';
  });
  
  // System settings state
  const [systemSettings, setSystemSettings] = useState(null);
  const [loadingSettings, setLoadingSettings] = useState(false);
  const [selectedAcademicYear, setSelectedAcademicYear] = useState('');
  const [updating, setUpdating] = useState(false);

  useEffect(() => {
    // Save to localStorage whenever fontSize changes
    localStorage.setItem('fontSize', fontSize.toString());
    // Apply font size to document root
    document.documentElement.style.fontSize = `${fontSize * 16}px`;
  }, [fontSize]);

  useEffect(() => {
    // Save density to localStorage
    localStorage.setItem('tableDensity', density);
    // Apply density class to body
    document.body.setAttribute('data-density', density);
  }, [density]);

  // Load saved font size on mount
  useEffect(() => {
    const saved = localStorage.getItem('fontSize');
    if (saved) {
      const size = parseFloat(saved);
      setFontSize(size);
      document.documentElement.style.fontSize = `${size * 16}px`;
    }
    
    const savedDensity = localStorage.getItem('tableDensity');
    if (savedDensity) {
      setDensity(savedDensity);
      document.body.setAttribute('data-density', savedDensity);
    }
  }, []);

  // Fetch system settings when modal opens (admin only)
  useEffect(() => {
    if (open && user?.role === 'admin' && activeTab === 'system') {
      fetchSystemSettings();
    }
  }, [open, activeTab, user]);

  const fetchSystemSettings = async () => {
    setLoadingSettings(true);
    try {
      const response = await api.get('/settings/system');
      setSystemSettings(response.data);
      setSelectedAcademicYear(response.data.active_academic_year?.id || '');
    } catch (error) {
      console.error('Error fetching system settings:', error);
      toast.error('Failed to load system settings');
    } finally {
      setLoadingSettings(false);
    }
  };

  const handleUpdateActiveYear = async () => {
    if (!selectedAcademicYear) {
      toast.warning('Please select an academic year');
      return;
    }

    setUpdating(true);
    try {
      await api.post('/settings/active-academic-year', {
        academic_year_id: selectedAcademicYear
      });
      
      toast.success('Active academic year updated successfully');
      fetchSystemSettings();
    } catch (error) {
      console.error('Error updating active year:', error);
      toast.error(error.response?.data?.message || 'Failed to update active academic year');
    } finally {
      setUpdating(false);
    }
  };

  const handleFontSizeChange = (e) => {
    setFontSize(Number(e.target.value));
  };

  const getFontSizeLabel = () => {
    if (fontSize <= 0.875) return 'Small';
    if (fontSize >= 1.125) return 'Large';
    return 'Medium';
  };

  const resetFontSize = () => {
    setFontSize(1);
    localStorage.setItem('fontSize', '1');
    document.documentElement.style.fontSize = '16px';
  };

  const resetAll = () => {
    resetFontSize();
    setDensity('comfortable');
    localStorage.setItem('tableDensity', 'comfortable');
    document.body.setAttribute('data-density', 'comfortable');
  };

  return (
    <Modal open={open} onClose={onClose} title="Settings" maxWidth="max-w-2xl">
      {/* Tabs */}
      <div className="border-b border-gray-200 dark:border-gray-700">
        <div className="flex gap-2 px-6 pt-4">
          <button
            onClick={() => setActiveTab('appearance')}
            className={`px-4 py-2 text-sm font-medium rounded-t-lg transition-colors ${
              activeTab === 'appearance'
                ? 'bg-white dark:bg-gray-800 text-green-600 dark:text-green-400 border-b-2 border-green-600'
                : 'text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-200'
            }`}
          >
            <div className="flex items-center gap-2">
              <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01" />
              </svg>
              Appearance
            </div>
          </button>
          
          {user?.role === 'admin' && (
            <button
              onClick={() => setActiveTab('system')}
              className={`px-4 py-2 text-sm font-medium rounded-t-lg transition-colors ${
                activeTab === 'system'
                  ? 'bg-white dark:bg-gray-800 text-green-600 dark:text-green-400 border-b-2 border-green-600'
                  : 'text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-200'
              }`}
            >
              <div className="flex items-center gap-2">
                <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                  <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
                System
              </div>
            </button>
          )}
        </div>
      </div>

      {/* Tab Content */}
      <div className="max-h-[70vh] overflow-y-auto">
        {activeTab === 'appearance' && (
          <div className="space-y-6 p-6">{/* Appearance content stays the same */}
        {/* Appearance Section */}
        <div>
          <h3 className="text-sm font-semibold text-gray-900 dark:text-white mb-3 flex items-center gap-2">
            <svg className="w-4 h-4 text-green-600 dark:text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01" />
            </svg>
            Appearance
          </h3>
          
          {/* Dark Mode Toggle */}
          <div className="flex items-center justify-between p-4 bg-white dark:bg-gray-800/50 rounded-lg border border-gray-200 dark:border-gray-700 hover:border-gray-300 dark:hover:border-gray-600 transition-colors">
            <div className="flex items-center gap-3">
              <div className="w-10 h-10 bg-gradient-to-br from-gray-100 to-gray-200 dark:from-gray-700 dark:to-gray-800 rounded-lg flex items-center justify-center shadow-sm">
                {darkMode ? (
                  <svg className="w-5 h-5 text-gray-700 dark:text-yellow-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />
                  </svg>
                ) : (
                  <svg className="w-5 h-5 text-yellow-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
                  </svg>
                )}
              </div>
              <div>
                <p className="text-sm font-medium text-gray-900 dark:text-white">Dark Mode</p>
                <p className="text-xs text-gray-500 dark:text-gray-400">
                  {darkMode ? 'Switch to light theme' : 'Switch to dark theme'}
                </p>
              </div>
            </div>
            <button
              onClick={toggleDarkMode}
              className={`relative inline-flex h-7 w-12 items-center rounded-full transition-colors shadow-inner ${
                darkMode ? 'bg-green-600 dark:bg-green-500' : 'bg-gray-300 dark:bg-gray-600'
              }`}
            >
              <span
                className={`inline-block h-5 w-5 transform rounded-full bg-white shadow-md transition-transform ${
                  darkMode ? 'translate-x-6' : 'translate-x-1'
                }`}
              />
            </button>
          </div>
        </div>

        {/* Font Size Section */}
        <div>
          <div className="flex items-center justify-between mb-3">
            <h3 className="text-sm font-semibold text-gray-900 dark:text-white flex items-center gap-2">
              <svg className="w-4 h-4 text-green-600 dark:text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M3 5h12M9 3v2m1.048 9.5A18.022 18.022 0 016.412 9m6.088 9h7M11 21l5-10 5 10M12.751 5C11.783 10.77 8.07 15.61 3 18.129" />
              </svg>
              Font Size
            </h3>
            <span className="text-xs font-medium text-green-600 dark:text-green-400 bg-green-50 dark:bg-green-900/30 px-2.5 py-1 rounded-md">
              {getFontSizeLabel()}
            </span>
          </div>
          
          <div className="space-y-4">
            {/* Slider */}
            <div className="px-1">
              <input
                type="range"
                min="0.75"
                max="1.25"
                step="0.0625"
                value={fontSize}
                onChange={handleFontSizeChange}
                className="w-full h-2 bg-gray-200 dark:bg-gray-700 rounded-lg appearance-none cursor-pointer slider"
                style={{
                  background: `linear-gradient(to right, #16a34a 0%, #16a34a ${((fontSize - 0.75) / 0.5) * 100}%, #e5e7eb ${((fontSize - 0.75) / 0.5) * 100}%, #e5e7eb 100%)`
                }}
              />
              <div className="flex justify-between text-xs text-gray-500 dark:text-gray-400 mt-1">
                <span>Small</span>
                <span>Medium</span>
                <span>Large</span>
              </div>
            </div>

            {/* Visual indicators */}
            <div className="flex items-center justify-between px-2">
              <div className="flex items-center gap-2">
                <svg className="w-4 h-4 text-gray-400 dark:text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M20 12H4" />
                </svg>
                <span className="text-xs text-gray-500 dark:text-gray-400">Smaller</span>
              </div>
              <div className="flex items-center gap-2">
                <span className="text-xs text-gray-500 dark:text-gray-400">Larger</span>
                <svg className="w-5 h-5 text-gray-400 dark:text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M12 4v16m8-8H4" />
                </svg>
              </div>
            </div>
          </div>
        </div>

        {/* Display Density Section */}
        <div>
          <h3 className="text-sm font-semibold text-gray-900 dark:text-white mb-3 flex items-center gap-2">
            <svg className="w-4 h-4 text-green-600 dark:text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M4 6h16M4 12h16M4 18h16" />
            </svg>
            Display Density
          </h3>
          
          <div className="grid grid-cols-3 gap-2">
            <button
              onClick={() => setDensity('compact')}
              className={`p-3 rounded-lg border-2 transition-all ${
                density === 'compact'
                  ? 'border-green-500 bg-green-50 dark:bg-green-900/20'
                  : 'border-gray-200 dark:border-gray-700 hover:border-gray-300 dark:hover:border-gray-600'
              }`}
            >
              <div className="space-y-1 mb-2">
                <div className="h-1 bg-gray-300 dark:bg-gray-600 rounded"></div>
                <div className="h-1 bg-gray-300 dark:bg-gray-600 rounded"></div>
                <div className="h-1 bg-gray-300 dark:bg-gray-600 rounded"></div>
                <div className="h-1 bg-gray-300 dark:bg-gray-600 rounded"></div>
              </div>
              <p className={`text-xs font-medium ${
                density === 'compact' ? 'text-green-600 dark:text-green-400' : 'text-gray-600 dark:text-gray-400'
              }`}>
                Compact
              </p>
            </button>

            <button
              onClick={() => setDensity('comfortable')}
              className={`p-3 rounded-lg border-2 transition-all ${
                density === 'comfortable'
                  ? 'border-green-500 bg-green-50 dark:bg-green-900/20'
                  : 'border-gray-200 dark:border-gray-700 hover:border-gray-300 dark:hover:border-gray-600'
              }`}
            >
              <div className="space-y-1.5 mb-2">
                <div className="h-1.5 bg-gray-300 dark:bg-gray-600 rounded"></div>
                <div className="h-1.5 bg-gray-300 dark:bg-gray-600 rounded"></div>
                <div className="h-1.5 bg-gray-300 dark:bg-gray-600 rounded"></div>
              </div>
              <p className={`text-xs font-medium ${
                density === 'comfortable' ? 'text-green-600 dark:text-green-400' : 'text-gray-600 dark:text-gray-400'
              }`}>
                Comfortable
              </p>
            </button>

            <button
              onClick={() => setDensity('spacious')}
              className={`p-3 rounded-lg border-2 transition-all ${
                density === 'spacious'
                  ? 'border-green-500 bg-green-50 dark:bg-green-900/20'
                  : 'border-gray-200 dark:border-gray-700 hover:border-gray-300 dark:hover:border-gray-600'
              }`}
            >
              <div className="space-y-2 mb-2">
                <div className="h-2 bg-gray-300 dark:bg-gray-600 rounded"></div>
                <div className="h-2 bg-gray-300 dark:bg-gray-600 rounded"></div>
              </div>
              <p className={`text-xs font-medium ${
                density === 'spacious' ? 'text-green-600 dark:text-green-400' : 'text-gray-600 dark:text-gray-400'
              }`}>
                Spacious
              </p>
            </button>
          </div>
          
          <p className="text-xs text-gray-500 dark:text-gray-400 mt-3">
            {density === 'compact' && 'More rows visible, less spacing'}
            {density === 'comfortable' && 'Balanced spacing (recommended)'}
            {density === 'spacious' && 'More spacing, easier to read'}
          </p>
        </div>

        {/* Preview Section */}
        <div className="p-4 bg-gradient-to-br from-gray-50 to-gray-100 dark:from-gray-800 dark:to-gray-800/50 rounded-lg border border-gray-200 dark:border-gray-700">
          <div className="flex items-center gap-2 mb-2">
            <svg className="w-4 h-4 text-gray-500 dark:text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
              <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
            </svg>
            <p className="text-xs font-medium text-gray-500 dark:text-gray-400">Preview</p>
          </div>
          <p className="text-gray-900 dark:text-white font-medium mb-2">
            The quick brown fox jumps over the lazy dog.
          </p>
          <p className="text-sm text-gray-600 dark:text-gray-400">
            Adjust the slider above to change the font size across the entire application.
          </p>
        </div>

        {/* Action Buttons */}
        <div className="flex gap-3 pt-2">
          <button
            onClick={resetAll}
            className="px-4 py-2.5 bg-gray-100 hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-200 rounded-lg font-medium transition-colors"
          >
            Reset All
          </button>
          <button
            onClick={onClose}
            className="flex-1 px-4 py-2.5 bg-green-600 hover:bg-green-700 dark:bg-green-600 dark:hover:bg-green-700 text-white rounded-lg font-medium transition-colors shadow-sm hover:shadow-md"
          >
            Done
          </button>
        </div>
          </div>
        )}

        {/* System Settings Tab */}
        {activeTab === 'system' && user?.role === 'admin' && (
          <div className="space-y-6 p-6">
            {loadingSettings ? (
              <div className="flex justify-center items-center py-12">
                <div className="w-8 h-8 border-4 border-green-200 border-t-green-600 rounded-full animate-spin"></div>
              </div>
            ) : (
              <>
                {/* Active Academic Year */}
                <div>
                  <h3 className="text-sm font-semibold text-gray-900 dark:text-white mb-3 flex items-center gap-2">
                    <svg className="w-4 h-4 text-green-600 dark:text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                    Active Academic Year
                  </h3>

                  {systemSettings?.active_academic_year ? (
                    <div className="bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 rounded-lg p-4 mb-4">
                      <div className="flex items-center justify-between">
                        <div>
                          <p className="text-sm text-green-600 dark:text-green-400 font-medium mb-1">Currently Active</p>
                          <p className="text-lg font-bold text-green-700 dark:text-green-300">
                            {systemSettings.active_academic_year.year_name}
                          </p>
                          <p className="text-xs text-gray-600 dark:text-gray-400 mt-1">
                            {new Date(systemSettings.active_academic_year.start_date).toLocaleDateString()} - {new Date(systemSettings.active_academic_year.end_date).toLocaleDateString()}
                          </p>
                        </div>
                        <div className="bg-green-500 text-white px-2.5 py-1 rounded-full text-xs font-medium">
                          ACTIVE
                        </div>
                      </div>
                    </div>
                  ) : (
                    <div className="bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 rounded-lg p-4 mb-4">
                      <div className="flex items-center gap-2">
                        <svg className="w-5 h-5 text-amber-600 dark:text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                          <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                        <p className="text-amber-700 dark:text-amber-300 text-sm font-medium">
                          No active academic year set
                        </p>
                      </div>
                    </div>
                  )}

                  <div className="space-y-3">
                    <label className="block text-xs font-medium text-gray-700 dark:text-gray-300">
                      Change Active Academic Year
                    </label>
                    <select
                      value={selectedAcademicYear}
                      onChange={(e) => setSelectedAcademicYear(e.target.value)}
                      className="w-full px-3 py-2 border border-gray-300 dark:border-gray-700 rounded-lg bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-white focus:ring-2 focus:ring-green-500 focus:border-transparent"
                    >
                      <option value="">Select academic year...</option>
                      {systemSettings?.academic_years?.map(year => (
                        <option key={year.id} value={year.id}>
                          {year.year_name} ({new Date(year.start_date).getFullYear()} - {new Date(year.end_date).getFullYear()})
                        </option>
                      ))}
                    </select>

                    <button
                      onClick={handleUpdateActiveYear}
                      disabled={updating || !selectedAcademicYear || selectedAcademicYear === systemSettings?.active_academic_year?.id}
                      className="w-full px-4 py-2 bg-green-600 text-white text-sm rounded-lg hover:bg-green-700 disabled:opacity-50 disabled:cursor-not-allowed transition-colors font-medium"
                    >
                      {updating ? 'Updating...' : 'Set as Active'}
                    </button>
                  </div>
                </div>

                {/* System Features */}
                <div>
                  <h3 className="text-sm font-semibold text-gray-900 dark:text-white mb-3 flex items-center gap-2">
                    <svg className="w-4 h-4 text-green-600 dark:text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                    </svg>
                    Enabled Features
                  </h3>

                  <div className="grid grid-cols-2 gap-2">
                    {systemSettings?.features && Object.entries(systemSettings.features).map(([key, enabled]) => (
                      <div key={key} className="flex items-center justify-between p-3 bg-gray-50 dark:bg-gray-800 rounded-lg">
                        <span className="text-xs font-medium text-gray-700 dark:text-gray-300 capitalize">
                          {key.replace(/_/g, ' ')}
                        </span>
                        <span className={`px-2 py-0.5 rounded text-xs font-medium ${
                          enabled 
                            ? 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400' 
                            : 'bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-400'
                        }`}>
                          {enabled ? '✓' : '✗'}
                        </span>
                      </div>
                    ))}
                  </div>
                </div>

                {/* System Info */}
                <div className="pt-4 border-t border-gray-200 dark:border-gray-700">
                  <h3 className="text-sm font-semibold text-gray-900 dark:text-white mb-3 flex items-center gap-2">
                    <svg className="w-4 h-4 text-green-600 dark:text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    System Information
                  </h3>

                  <div className="space-y-2 text-xs">
                    <div className="flex justify-between py-1">
                      <span className="text-gray-600 dark:text-gray-400">System Name</span>
                      <span className="font-medium text-gray-900 dark:text-white">{systemSettings?.system_name}</span>
                    </div>
                    <div className="flex justify-between py-1">
                      <span className="text-gray-600 dark:text-gray-400">Academic Years</span>
                      <span className="font-medium text-gray-900 dark:text-white">{systemSettings?.academic_years?.length || 0}</span>
                    </div>
                    <div className="flex justify-between py-1">
                      <span className="text-gray-600 dark:text-gray-400">Version</span>
                      <span className="font-medium text-gray-900 dark:text-white">2.0.0</span>
                    </div>
                  </div>
                </div>
              </>
            )}
          </div>
        )}
      </div>

      <style jsx>{`
        .slider::-webkit-slider-thumb {
          appearance: none;
          width: 20px;
          height: 20px;
          border-radius: 50%;
          background: #16a34a;
          cursor: pointer;
          box-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
        }

        .slider::-moz-range-thumb {
          width: 20px;
          height: 20px;
          border-radius: 50%;
          background: #16a34a;
          cursor: pointer;
          border: none;
          box-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
        }

        .dark .slider::-webkit-slider-thumb {
          background: #22c55e;
        }

        .dark .slider::-moz-range-thumb {
          background: #22c55e;
        }
      `}</style>
    </Modal>
  );
}
