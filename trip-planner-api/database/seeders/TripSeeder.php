<?php

namespace Database\Seeders;

use App\Models\Trip;
use App\Models\User;
use Illuminate\Database\Seeder;

class TripSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::where('email', 'test@viagem.com')->firstOrFail();

        $trips = [
            [
                'name' => 'Férias em Lisboa',
                'destination' => 'Lisboa, Portugal',
                'destination_lat' => 38.7169,
                'destination_lng' => -9.1399,
                'start_date' => '2025-07-10',
                'end_date' => '2025-07-17',
                'description' => 'Uma semana a explorar a capital portuguesa.',
            ],
            [
                'name' => 'City Break em Paris',
                'destination' => 'Paris, França',
                'destination_lat' => 48.8566,
                'destination_lng' => 2.3522,
                'start_date' => '2025-09-05',
                'end_date' => '2025-09-10',
                'description' => 'Fim de semana alargado em Paris.',
            ],
        ];

        foreach ($trips as $trip) {
            Trip::firstOrCreate(
                [
                    'user_id' => $user->id,
                    'name' => $trip['name'],
                ],
                $trip + ['user_id' => $user->id]
            );
        }
    }
}
