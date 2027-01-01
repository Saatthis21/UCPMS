<?php

namespace Database\Seeders;

use App\Models\PtjDepartment;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PtjDepartmentSeeder extends Seeder
{
    public function run(): void
    {
        $departments = [
            'FKOM' => 'Faculty of Computing',
            'FTKKP' => 'Faculty of Chemical and Process Engineering Technology',
            'FTKA' => 'Faculty of Civil Engineering Technology',
            'FTKEE' => 'Faculty of Electrical and Electronics Engineering Technology',
            'FTKPM' => 'Faculty of Manufacturing and Mechatronic Engineering Technology',
            'FTKMA' => 'Faculty of Mechanical and Automotive Engineering Technology',
            'FIST' => 'Faculty of Industrial Sciences and Technology',
            'FIM' => 'Faculty of Industrial Management',
            'PSM' => 'Centre for Mathematical Sciences',
            'PBM' => 'Centre for Modern Languages',
        ];

        DB::transaction(function () use ($departments) {
            foreach ($departments as $code => $name) {
                PtjDepartment::updateOrCreate(
                    ['department_code' => $code],
                    ['department_name' => $name, 'is_active' => true]
                );
            }
        });
    }
}
