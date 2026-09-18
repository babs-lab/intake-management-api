<?php

namespace Database\Seeders;

use App\Models\Department;
use Illuminate\Database\Seeder;

class DepartmentSeeder extends Seeder
{
    public function run(): void
    {
        $departments = [
            ['name' => 'Finances', 'name_en' => 'Finance'],
            ['name' => 'Ressources Humaines', 'name_en' => 'Human Resources'],
            ['name' => 'Opérations', 'name_en' => 'Operations'],
            ['name' => 'Médical', 'name_en' => 'Medical'],
            ['name' => 'Information System', 'name_en' => 'Information System'],
            ['name' => 'Logistique', 'name_en' => 'Logistics'],
            ['name' => 'Supply', 'name_en' => 'Supply'],
            ['name' => 'Juridique', 'name_en' => 'Legal'],
            ['name' => 'Direction Générale', 'name_en' => 'General Management'],
            ['name' => 'Communication', 'name_en' => 'Communication'],
            ['name' => 'Association', 'name_en' => 'Association'],
        ];

        foreach ($departments as $dept) {
            Department::firstOrCreate(
                ['name' => $dept['name']],
                $dept
            );
        }
    }
}
