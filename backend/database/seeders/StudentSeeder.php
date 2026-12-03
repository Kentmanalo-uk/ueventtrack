<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class StudentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $students = [
            [
                'student_id' => '2021-00001',
                'first_name' => 'Juan',
                'last_name' => 'Dela Cruz',
                'email' => 'juan.delacruz@student.edu',
                'password' => Hash::make('password123'),
                'course' => 'BSIT',
                'year_level' => '3',
                'barcode' => 'STU-2021-00001',
                'status' => 'active',
            ],
            [
                'student_id' => '2021-00002',
                'first_name' => 'Maria',
                'last_name' => 'Santos',
                'email' => 'maria.santos@student.edu',
                'password' => Hash::make('password123'),
                'course' => 'BSIT',
                'year_level' => '3',
                'barcode' => 'STU-2021-00002',
                'status' => 'active',
            ],
            [
                'student_id' => '2021-00003',
                'first_name' => 'Jose',
                'last_name' => 'Reyes',
                'email' => 'jose.reyes@student.edu',
                'password' => Hash::make('password123'),
                'course' => 'BSCPE',
                'year_level' => '2',
                'barcode' => 'STU-2021-00003',
                'status' => 'active',
            ],
            [
                'student_id' => '2021-00004',
                'first_name' => 'Ana',
                'last_name' => 'Garcia',
                'email' => 'ana.garcia@student.edu',
                'password' => Hash::make('password123'),
                'course' => 'BSHM',
                'year_level' => '4',
                'barcode' => 'STU-2021-00004',
                'status' => 'active',
            ],
            [
                'student_id' => '2021-00005',
                'first_name' => 'Pedro',
                'last_name' => 'Gonzales',
                'email' => 'pedro.gonzales@student.edu',
                'password' => Hash::make('password123'),
                'course' => 'BSEDUC',
                'year_level' => '1',
                'barcode' => 'STU-2021-00005',
                'status' => 'active',
            ],
        ];

        foreach ($students as $studentData) {
            // Create student record
            $student = Student::firstOrCreate(
                ['student_id' => $studentData['student_id']],
                $studentData
            );

            // Create user account for the student
            User::firstOrCreate(
                ['email' => $studentData['email']],
                [
                    'name' => $studentData['first_name'] . ' ' . $studentData['last_name'],
                    'email' => $studentData['email'],
                    'password' => Hash::make('password123'),
                    'role' => 'student',
                    'student_record_id' => $student->id,
                ]
            );

            echo "✓ Created: {$studentData['first_name']} {$studentData['last_name']} ({$studentData['student_id']})\n";
        }

        echo "\n✅ Student seeding completed!\n";
        echo "Total students: " . Student::count() . "\n";
        echo "\nTest credentials:\n";
        echo "Email: juan.delacruz@student.edu\n";
        echo "Password: password123\n";
    }
}

