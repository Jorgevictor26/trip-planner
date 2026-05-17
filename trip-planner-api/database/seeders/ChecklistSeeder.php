<?php

namespace Database\Seeders;

use App\Models\Checklist;
use App\Models\ChecklistItem;
use App\Models\Trip;
use Illuminate\Database\Seeder;

class ChecklistSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['label' => 'Passaporte', 'sort_order' => 1],
            ['label' => 'Bilhetes', 'sort_order' => 2],
            ['label' => 'Mala', 'sort_order' => 3],
            ['label' => 'Carregador', 'sort_order' => 4],
            ['label' => 'Dinheiro', 'sort_order' => 5],
            ['label' => 'Documentos', 'sort_order' => 6],
        ];

        Trip::whereIn('name', ['Férias em Lisboa', 'City Break em Paris'])->get()->each(function (Trip $trip) use ($items): void {
            $checklist = Checklist::firstOrCreate(['trip_id' => $trip->id]);

            foreach ($items as $item) {
                ChecklistItem::firstOrCreate(
                    [
                        'checklist_id' => $checklist->id,
                        'sort_order' => $item['sort_order'],
                    ],
                    [
                        'label' => $item['label'],
                        'is_checked' => false,
                    ]
                );
            }
        });
    }
}
