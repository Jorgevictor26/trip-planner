<?php

namespace Database\Seeders;

use App\Models\Budget;
use App\Models\BudgetCategory;
use App\Models\Trip;
use Illuminate\Database\Seeder;

class BudgetSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Voos', 'planned_amount' => 700],
            ['name' => 'Hotel', 'planned_amount' => 600],
            ['name' => 'Alimentação', 'planned_amount' => 400],
            ['name' => 'Passeios', 'planned_amount' => 300],
        ];

        Trip::whereIn('name', ['Férias em Lisboa', 'City Break em Paris'])->get()->each(function (Trip $trip) use ($categories): void {
            $budget = Budget::firstOrCreate(
                ['trip_id' => $trip->id],
                [
                    'total_amount' => 2000,
                    'currency' => 'EUR',
                ]
            );

            foreach ($categories as $category) {
                BudgetCategory::firstOrCreate(
                    [
                        'budget_id' => $budget->id,
                        'name' => $category['name'],
                    ],
                    ['planned_amount' => $category['planned_amount']]
                );
            }
        });
    }
}
