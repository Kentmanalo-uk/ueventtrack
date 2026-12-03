<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\User;
use Illuminate\Database\Seeder;
use Carbon\Carbon;

class EventSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get the first admin user to be the organizer
        $admin = User::where('role', 'admin')->first();
        
        if (!$admin) {
            $this->command->error('❌ No admin user found. Please run UserSeeder first.');
            return;
        }

        // Create the main event: USG Meeting for Acquaintance
        $event = Event::create([
            'event_name' => 'USG Meeting for Acquaintance',
            'description' => 'Welcome and acquaintance party for all students. Get to know your USG officers and fellow students. This is a mandatory event for all enrolled students. Attendance will be recorded and refreshments will be served.',
            'program' => 'All Programs',
            'event_date' => Carbon::now()->addDays(3), // 3 days from now
            'start_time' => '14:00:00', // 2:00 PM
            'end_time' => '17:00:00',   // 5:00 PM
            'event_type' => 'full_day',
            'check_in_start' => '13:30:00', // Check-in opens 30 mins before
            'check_in_end' => '14:30:00',   // Check-in closes 30 mins after start
            'venue' => 'Main Gymnasium',
            'venue_lat' => 12.4523,  // Example coordinates (adjust to actual venue)
            'venue_lng' => 121.4321,
            'venue_radius' => 100,   // 100 meters radius
            'require_location' => true,
            'status' => 'upcoming',
            'created_by' => $admin->id,
        ]);

        $this->command->info('✅ Created event: ' . $event->event_name);
        $this->command->info('📅 Date: ' . $event->event_date->format('F d, Y'));
        $this->command->info('🕐 Time: ' . Carbon::parse($event->start_time)->format('h:i A') . ' - ' . Carbon::parse($event->end_time)->format('h:i A'));
        $this->command->info('📍 Venue: ' . $event->venue);
        $this->command->info('🎫 Barcode: EVENT-' . $event->id);
        $this->command->info('📱 GPS Required: Yes (within ' . $event->venue_radius . 'm)');

        // Create additional sample events
        $additionalEvents = [
            [
                'event_name' => 'Campus Leadership Summit',
                'description' => 'Annual leadership training and workshop for student leaders. Learn essential skills in organization, communication, and project management.',
                'program' => 'All Programs',
                'event_date' => Carbon::now()->addDays(10),
                'start_time' => '08:00:00',
                'end_time' => '12:00:00',
                'event_type' => 'morning_only',
                'check_in_start' => '07:30:00',
                'check_in_end' => '08:30:00',
                'venue' => 'Auditorium',
                'venue_lat' => 12.4525,
                'venue_lng' => 121.4323,
                'venue_radius' => 50,
                'require_location' => true,
                'status' => 'upcoming',
            ],
            [
                'event_name' => 'General Assembly - First Semester',
                'description' => 'First semester general assembly. Mandatory attendance for all students. Discussion of semester activities, budget allocation, and upcoming projects.',
                'program' => 'All Programs',
                'event_date' => Carbon::now()->addDays(15),
                'start_time' => '13:00:00',
                'end_time' => '16:00:00',
                'event_type' => 'afternoon_only',
                'check_in_start' => '12:30:00',
                'check_in_end' => '13:30:00',
                'venue' => 'Auditorium',
                'venue_lat' => 12.4520,
                'venue_lng' => 121.4318,
                'venue_radius' => 80,
                'require_location' => true,
                'status' => 'upcoming',
            ],
            [
                'event_name' => 'Sports Fest Opening Ceremony',
                'description' => 'Opening ceremony of the annual sports festival. All students are encouraged to participate and show school spirit!',
                'program' => 'All Programs',
                'event_date' => Carbon::now()->addDays(20),
                'start_time' => '07:00:00',
                'end_time' => '17:00:00',
                'event_type' => 'full_day',
                'check_in_start' => '06:30:00',
                'check_in_end' => '08:00:00',
                'venue' => 'Front of Oval',
                'venue_lat' => 12.4530,
                'venue_lng' => 121.4330,
                'venue_radius' => 150,
                'require_location' => true,
                'status' => 'upcoming',
            ],
            [
                'event_name' => 'Tree Planting Activity',
                'description' => 'Community outreach program: tree planting activity at the nearby mountain area. Students will contribute to environmental conservation.',
                'program' => 'BSEd',
                'event_date' => Carbon::now()->addDays(25),
                'start_time' => '06:00:00',
                'end_time' => '12:00:00',
                'event_type' => 'morning_only',
                'check_in_start' => '05:30:00',
                'check_in_end' => '06:30:00',
                'venue' => 'Front of Oval',
                'venue_lat' => 12.4600,
                'venue_lng' => 121.4400,
                'venue_radius' => 200,
                'require_location' => true,
                'status' => 'upcoming',
            ],
        ];

        foreach ($additionalEvents as $eventData) {
            $eventData['created_by'] = $admin->id;
            Event::create($eventData);
        }

        $this->command->info('');
        $this->command->info('✅ Created ' . (count($additionalEvents) + 1) . ' total events');
        $this->command->info('');
        $this->command->info('📋 Event Summary:');
        $this->command->info('   1. USG Meeting for Acquaintance (Main Event)');
        $this->command->info('   2. Campus Leadership Summit');
        $this->command->info('   3. General Assembly - First Semester');
        $this->command->info('   4. Sports Fest Opening Ceremony');
        $this->command->info('   5. Tree Planting Activity');
    }
}
