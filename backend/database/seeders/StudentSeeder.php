<?php

namespace Database\Seeders;

use App\Models\Student;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class StudentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Clear existing students first
        $this->command->info('🗑️  Clearing existing students...');
        Student::query()->delete();
        
        // Define course distribution for 100 students
        $courses = [
            'BSIT' => 15,
            'BSCpE' => 12,
            'BSHM' => 11,
            'BSPolSci' => 10,
            'BSCrim' => 11,
            'BSEd' => 10,
            'BSTM' => 10,
            'BSEntrep' => 10,
            'BSFI' => 11,
        ];

        $firstNames = [
            'Juan', 'Maria', 'Pedro', 'Ana', 'Jose', 'Rosa', 'Miguel', 'Sofia', 'Carlos', 'Isabel',
            'Rafael', 'Elena', 'Luis', 'Carmen', 'Ricardo', 'Gloria', 'Manuel', 'Patricia', 'Fernando', 'Laura',
            'Gabriel', 'Lucia', 'Antonio', 'Diana', 'Enrique', 'Beatriz', 'Roberto', 'Melissa', 'Daniel', 'Angelica',
            'Francisco', 'Teresa', 'Ramon', 'Cristina', 'Alberto', 'Margarita', 'Eduardo', 'Angela', 'Alejandro', 'Sandra',
            'Jorge', 'Monica', 'Javier', 'Silvia', 'Victor', 'Veronica', 'Oscar', 'Natalia', 'Mario', 'Gabriela',
            'Sergio', 'Adriana', 'Raul', 'Carolina', 'Pablo', 'Daniela', 'Andres', 'Valeria', 'Diego', 'Paola',
            'Marcos', 'Lorena', 'Arturo', 'Fernanda', 'Ernesto', 'Claudia', 'Guillermo', 'Alicia', 'Julio', 'Raquel',
            'Rodrigo', 'Susana', 'Felipe', 'Marta', 'Alfredo', 'Lidia', 'Hector', 'Pilar', 'Ignacio', 'Irene',
            'Ruben', 'Eva', 'Salvador', 'Julia', 'Tomas', 'Rocio', 'Jaime', 'Olga', 'Emilio', 'Inmaculada',
            'Nicolas', 'Amparo', 'Jesus', 'Dolores', 'Miguel Angel', 'Josefa', 'David', 'Concepcion'
        ];

        $lastNames = [
            'Dela Cruz', 'Santos', 'Reyes', 'Garcia', 'Cruz', 'Mendoza', 'Torres', 'Ramos', 'Flores', 'Gomez',
            'Morales', 'Castillo', 'Hernandez', 'Lopez', 'Perez', 'Rivera', 'Diaz', 'Jimenez', 'Navarro', 'Vazquez',
            'Ortiz', 'Ruiz', 'Mendez', 'Castro', 'Ramirez', 'Santiago', 'Fernandez', 'Aquino', 'Bautista', 'Villanueva',
            'Martinez', 'Rodriguez', 'Gonzalez', 'Sanchez', 'Romero', 'Soto', 'Alvarez', 'Gutierrez', 'Vargas', 'Medina',
            'Silva', 'Moreno', 'Suarez', 'Ortega', 'Delgado', 'Rojas', 'Mejia', 'Pena', 'Rios', 'Aguilar'
        ];

        $students = [];
        $studentNum = 1;

        foreach ($courses as $course => $count) {
            for ($i = 0; $i < $count; $i++) {
                // Determine year level (distribute evenly)
                $yearLevel = (($studentNum - 1) % 4) + 1;
                
                // Determine academic year based on year level
                $academicYear = 2025 - ($yearLevel - 1);

                // Get unique names combination
                $firstNameIndex = ($studentNum - 1) % count($firstNames);
                $lastNameIndex = ($studentNum - 1) % count($lastNames);
                
                $firstName = $firstNames[$firstNameIndex];
                $lastName = $lastNames[$lastNameIndex];
                
                // Create unique email with student number to avoid duplicates
                $emailName = strtolower(str_replace(' ', '', $firstName));
                $emailLast = strtolower(str_replace(' ', '', $lastName));
                $email = $emailName . '.' . $emailLast . $studentNum . '@gmail.com';
                
                // Create student ID with academic year - use 5 digits
                $studentId = sprintf('%d-%05d', $academicYear, $studentNum);

                $students[] = [
                    'student_id' => $studentId,
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'email' => $email,
                    'course' => $course,
                    'year_level' => $yearLevel,
                    'password' => Hash::make('password123'),
                    'barcode' => 'STU-' . $studentId,
                    'status' => 'active',
                    'archived' => false,
                ];

                $studentNum++;
            }
        }

        // Insert all students
        foreach ($students as $studentData) {
            Student::create($studentData);
        }

        $this->command->info('✅ Created ' . count($students) . ' students with Gmail addresses.');
        $this->command->info('📧 All students use password: password123');
        $this->command->info('');
        $this->command->info('📊 Course Distribution:');
        foreach ($courses as $course => $count) {
            $this->command->info("   • $course: $count students");
        }
        $this->command->info('');
        $this->command->info('🎓 Year Level Distribution: 25 per year (1st to 4th)');
    }
}
