<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class StudentsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Sample courses at Mindoro State University - Bongabong Campus
        $courses = [
            'BSIT', // Bachelor of Science in Information Technology
            'BSCS', // Bachelor of Science in Computer Science
            'BSBA', // Bachelor of Science in Business Administration
            'BEED', // Bachelor of Elementary Education
            'BSED', // Bachelor of Secondary Education
            'BSA',  // Bachelor of Science in Agriculture
            'BSAB', // Bachelor of Science in Agribusiness
            'BSCrim', // Bachelor of Science in Criminology
            'BSHM', // Bachelor of Science in Hospitality Management
            'BSN',  // Bachelor of Science in Nursing
        ];

        // Filipino first names
        $firstNames = [
            // Male names
            'John', 'Mark', 'Paul', 'Joshua', 'Christian', 'Angelo', 'James', 'Michael', 'Daniel', 'David',
            'Kenneth', 'Jose', 'Ryan', 'Kevin', 'Jason', 'Justin', 'Carl', 'Ron', 'Jay', 'Marc',
            'Kyle', 'Gabriel', 'Raphael', 'Emmanuel', 'Francis', 'Andrew', 'Peter', 'Matthew', 'Luke', 'Simon',
            'Ian', 'Nathan', 'Ethan', 'Liam', 'Noah', 'Oliver', 'Elijah', 'William', 'Benjamin', 'Lucas',
            'Mason', 'Alexander', 'Henry', 'Jacob', 'Jack', 'Sebastian', 'Samuel', 'Owen', 'Carter', 'Wyatt',
            // Female names
            'Maria', 'Ana', 'Rose', 'Grace', 'Faith', 'Hope', 'Joy', 'Angel', 'Princess', 'Queen',
            'Nicole', 'Michelle', 'Christine', 'Catherine', 'Stephanie', 'Angela', 'Jessica', 'Jennifer', 'Sarah', 'Hannah',
            'Samantha', 'Sophia', 'Isabella', 'Olivia', 'Emma', 'Ava', 'Mia', 'Charlotte', 'Amelia', 'Harper',
            'Evelyn', 'Abigail', 'Emily', 'Elizabeth', 'Sofia', 'Avery', 'Ella', 'Scarlett', 'Grace', 'Chloe',
            'Victoria', 'Riley', 'Aria', 'Lily', 'Zoey', 'Nora', 'Luna', 'Stella', 'Aurora', 'Violet',
        ];

        // Filipino last names
        $lastNames = [
            'Reyes', 'Santos', 'Cruz', 'Garcia', 'Gonzales', 'Ramos', 'Flores', 'Mendoza', 'Rivera', 'Torres',
            'Del Rosario', 'De Guzman', 'Fernandez', 'Villanueva', 'Castro', 'Martinez', 'Hernandez', 'Lopez', 'Gomez', 'Perez',
            'Rodriguez', 'Sanchez', 'Ramirez', 'Morales', 'Jimenez', 'Alvarez', 'Romero', 'Diaz', 'Aquino', 'Soriano',
            'Bautista', 'Santiago', 'Pascual', 'Tolentino', 'Estrada', 'Mercado', 'Navarro', 'Galang', 'Marquez', 'Valdez',
            'Velasco', 'Aguilar', 'Salazar', 'Castillo', 'Medina', 'Ortega', 'Luna', 'Cabrera', 'Vargas', 'Moreno',
            'Guerrero', 'Campos', 'Rojas', 'Suarez', 'Dominguez', 'Vega', 'Nunez', 'Soto', 'Pena', 'Rios',
            'Molina', 'Figueroa', 'Contreras', 'Lara', 'Espinosa', 'Silva', 'Mejia', 'Ayala', 'Villa', 'Cordero',
            'Manalo', 'Enriquez', 'Antonio', 'Francisco', 'Domingo', 'Agustin', 'Dela Rosa', 'Miranda', 'Velasquez', 'Padilla',
        ];

        $students = [];
        $currentYear = date('Y');
        $currentMonth = date('m');

        for ($i = 1; $i <= 150; $i++) {
            // Generate realistic student ID (format: YYYY-XXXXX)
            $studentId = ($currentYear - rand(0, 4)) . '-' . str_pad($i, 5, '0', STR_PAD_LEFT);
            
            // Random student info
            $firstName = $firstNames[array_rand($firstNames)];
            $lastName = $lastNames[array_rand($lastNames)];
            $course = $courses[array_rand($courses)];
            $yearLevel = rand(1, 4);
            
            // Generate email based on name and student ID
            $emailName = strtolower($firstName . '.' . $lastName);
            $email = $emailName . substr($studentId, -3) . '@minsu.edu.ph';
            
            // Generate barcode (using student ID format)
            $barcode = str_replace('-', '', $studentId);
            
            // Random status (90% active, 10% inactive)
            $status = rand(1, 100) <= 90 ? 'active' : 'inactive';
            
            // Random archived status (95% not archived, 5% archived)
            $archived = rand(1, 100) <= 5 ? 1 : 0;
            
            // Random creation date (within last 2 years)
            $daysAgo = rand(0, 730);
            $createdAt = date('Y-m-d H:i:s', strtotime("-$daysAgo days"));
            $updatedAt = date('Y-m-d H:i:s', strtotime("-" . rand(0, $daysAgo) . " days"));
            
            // Password (hashed "password123")
            $password = Hash::make('password123');
            
            $students[] = [
                'student_id' => $studentId,
                'first_name' => $firstName,
                'last_name' => $lastName,
                'email' => $email,
                'course' => $course,
                'year_level' => $yearLevel,
                'barcode' => $barcode,
                'face_data' => null, // Face data would be enrolled separately
                'profile_image' => null,
                'status' => $status,
                'archived' => $archived,
                'password' => $password,
                'face_enrolled_at' => null,
                'created_at' => $createdAt,
                'updated_at' => $updatedAt,
            ];
        }

        // Insert in chunks to avoid memory issues
        $chunks = array_chunk($students, 50);
        foreach ($chunks as $chunk) {
            DB::table('students')->insert($chunk);
        }

        $this->command->info('✅ Successfully seeded 150 student records!');
        $this->command->info('📧 Default password for all students: password123');
        $this->command->info('🎓 Courses: BSIT, BSCS, BSBA, BEED, BSED, BSA, BSAB, BSCrim, BSHM, BSN');
        $this->command->info('📊 Distribution:');
        $this->command->info('   - Active students: ~135 (90%)');
        $this->command->info('   - Inactive students: ~15 (10%)');
        $this->command->info('   - Archived students: ~8 (5%)');
    }
}
