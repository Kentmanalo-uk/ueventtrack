<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use Illuminate\Http\Request;

class SystemSettingsController extends Controller
{
    /**
     * Get system settings including active academic year
     */
    public function index()
    {
        $activeYear = AcademicYear::active();
        
        $settings = [
            'active_academic_year' => $activeYear,
            'academic_years' => AcademicYear::notArchived()->orderBy('start_date', 'desc')->get(),
            'system_name' => config('app.name', 'U-EventTrack'),
            'features' => [
                'facial_recognition' => true,
                'gps_tracking' => true,
                'morning_afternoon_sessions' => true,
                'fine_management' => true,
            ],
        ];
        
        return response()->json($settings);
    }
    
    /**
     * Update active academic year
     */
    public function setActiveAcademicYear(Request $request)
    {
        $request->validate([
            'academic_year_id' => 'required|exists:academic_years,id',
        ]);
        
        $academicYear = AcademicYear::findOrFail($request->academic_year_id);
        
        // Cannot activate an archived year
        if ($academicYear->is_archived) {
            return response()->json([
                'message' => 'Cannot activate an archived academic year'
            ], 400);
        }
        
        $academicYear->activate();
        
        return response()->json([
            'message' => 'Active academic year updated successfully',
            'active_academic_year' => $academicYear->fresh()
        ]);
    }
    
    /**
     * Get active academic year info
     */
    public function getActiveAcademicYear()
    {
        $activeYear = AcademicYear::active();
        
        if (!$activeYear) {
            return response()->json([
                'message' => 'No active academic year set',
                'active_academic_year' => null
            ], 404);
        }
        
        return response()->json([
            'active_academic_year' => $activeYear
        ]);
    }
}
