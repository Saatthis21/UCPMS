<?php

namespace Database\Seeders;

use App\Models\PtjDepartment;
use App\Models\PtjBudget;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PtjBudgetSeeder extends Seeder
{
    public function run(): void
    {
        $year = 2027;
        $allocations = [
            'FKOM' => 300000,
            'FTKKP' => 300000,
            'FTKA' => 300000,
            'FTKEE' => 300000,
            'FTKPM' => 300000,
            'FTKMA' => 300000,
            'FIST' => 300000,
            'FIM' => 300000,
            'PSM' => 300000,
            'PBM' => 300000,
        ];

        DB::transaction(function () use ($year, $allocations) {
            foreach ($allocations as $code => $amount) {
                $department = PtjDepartment::where('department_code', $code)->firstOrFail();
                $matches = PtjBudget::where('ptj_id', $department->ptj_id)
                    ->where('budget_year', $year)->lockForUpdate()->get();

                if ($matches->count() > 1) {
                    throw new \RuntimeException("Duplicate {$year} budgets for {$code}. Review before seeding.");
                }

                $budget = $matches->first();

                if (!$budget) {
                    PtjBudget::create([
                        'ptj_id' => $department->ptj_id,
                        'budget_year' => $year,
                        'allocated_amount' => $amount,
                        'used_amount' => 0,
                        'reserved_amount' => 0,
                    ]);
                    continue;
                }

                if ((float) $budget->used_amount + (float) $budget->reserved_amount > $amount) {
                    throw new \RuntimeException("Allocation for {$code} is below existing commitments.");
                }

                // Do not reset balances on a normal seeder run.
                $budget->allocated_amount = $amount;
                $budget->save();
            }
        });
    }
}
