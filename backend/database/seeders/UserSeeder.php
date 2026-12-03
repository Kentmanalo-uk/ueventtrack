<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Clear existing admin users
        $this->command->info('🗑️  Clearing existing users...');
        User::query()->delete();
        
        $admin = User::create([
            'name' => 'System Administrator',
            'email' => 'admin@minsu.edu.ph',
            'password' => Hash::make('admin123'),
            'role' => 'admin',
            'usg_position' => 'System Administrator',
            'archived' => false,
        ]);

        $this->command->info('✅ Created admin user');
        $this->command->info('');
        $this->command->info('👤 Admin Login:');
        $this->command->info('   Email: admin@minsu.edu.ph');
        $this->command->info('   Password: admin123');
    }
}
