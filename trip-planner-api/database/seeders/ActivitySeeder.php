<?php

namespace Database\Seeders;

use App\Models\Activity;
use App\Models\Trip;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class ActivitySeeder extends Seeder
{
    public function run(): void
    {
        $activities = [
            ['title' => 'Chegada e check-in', 'sort_order' => 1],
            ['title' => 'Visita ao centro histórico', 'sort_order' => 2],
            ['title' => 'Dia livre e museus', 'sort_order' => 3],
        ];

        Trip::whereIn('name', ['Férias em Lisboa', 'City Break em Paris'])->get()->each(function (Trip $trip) use ($activities): void {
            foreach ($activities as $index => $activity) {
                Activity::firstOrCreate(
                    [
                        'trip_id' => $trip->id,
                        'sort_order' => $activity['sort_order'],
                    ],
                    [
                        'title' => $activity['title'],
                        'activity_date' => Carbon::parse($trip->start_date)->addDays($index)->toDateString(),
                    ]
                );
            }
        });
    }
}
