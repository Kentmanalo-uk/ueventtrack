<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->command->info('🌱 Starting database seeding...');
        $this->command->info('');

        // Seed in order
        $this->call([
            UserSeeder::class,         // Create admin user
            StudentSeeder::class,      // Create 100 students with Gmail
            EventSeeder::class,        // Create events including USG Meeting for Acquaintance
            AttendanceSeeder::class,   // Create attendance records (present & late)
            FineSeeder::class,         // Create fines for late & absent students
        ]);

        $this->command->info('');
        $this->command->info('✅ Database seeding completed successfully!');
        $this->command->info('');
        $this->command->info('📊 Summary:');
        $this->command->info('   • Admin: 1 user');
        $this->command->info('   • Students: 100 students (all with @gmail.com)');
        $this->command->info('   • Events: 5 events (including USG Meeting for Acquaintance)');
        $this->command->info('   • Attendance: ~60 records (present & late)');
        $this->command->info('   • Fines: ~38 fines (late + absent violations)');
        $this->command->info('');
        $this->command->info('🔐 Login Credentials:');
        $this->command->info('   Admin: admin@minsu.edu.ph / admin123');
        $this->command->info('   Students: (email from list) / password123');
        $this->command->info('');
        $this->command->info('🎯 Main Event: USG Meeting for Acquaintance');
        $this->command->info('   📅 Scheduled 3 days from now');
        $this->command->info('   🕐 2:00 PM - 5:00 PM');
        $this->command->info('   📍 Main Gymnasium');
        $this->command->info('');
    }
}
