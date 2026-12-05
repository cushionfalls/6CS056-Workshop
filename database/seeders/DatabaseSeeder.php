<?php

namespace Database\Seeders;

use App\Models\Student;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            AdminSeeder::class,
        ]);

        Student::firstOrCreate(
            ['email' => 'john.doe@example.com'],
            [
                'name' => 'John Doe',
                'phone' => '9841234567',
                'address' => 'Kathmandu, Nepal',
                'date_of_birth' => '2001-05-15',
            ]
        );

        Student::firstOrCreate(
            ['email' => 'jane.smith@example.com'],
            [
                'name' => 'Jane Smith',
                'phone' => '9801234567',
                'address' => 'Pokhara, Nepal',
                'date_of_birth' => '2002-08-22',
            ]
        );
    }
}
