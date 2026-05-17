<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class DestinationController extends Controller
{
    public function weather(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'lat' => ['required', 'numeric'],
            'lng' => ['required', 'numeric'],
        ]);

        $key = config('services.openweathermap.key');

        if (blank($key)) {
            return $this->serviceUnavailableResponse();
        }

        try {
            $response = Http::timeout(10)->get('https://api.openweathermap.org/data/2.5/weather', [
                'lat' => $validated['lat'],
                'lon' => $validated['lng'],
                'appid' => $key,
                'units' => 'metric',
                'lang' => 'pt',
            ]);
        } catch (ConnectionException) {
            return $this->serviceUnavailableResponse();
        }

        if (! $response->successful()) {
            return $this->serviceUnavailableResponse();
        }

        $data = $response->json();
        $weather = $data['weather'][0] ?? [];
        $main = $data['main'] ?? [];
        $wind = $data['wind'] ?? [];
        $icon = $weather['icon'] ?? null;

        return response()->json([
            'city' => $data['name'] ?? '',
            'temp' => (float) ($main['temp'] ?? 0),
            'feels_like' => (float) ($main['feels_like'] ?? 0),
            'condition' => $weather['main'] ?? '',
            'description' => $weather['description'] ?? '',
            'humidity' => (int) ($main['humidity'] ?? 0),
            'wind_speed' => (float) ($wind['speed'] ?? 0),
            'icon_url' => $icon ? "https://openweathermap.org/img/wn/{$icon}@2x.png" : '',
        ]);
    }

    public function places(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'query' => ['required', 'string'],
            'type' => ['required', 'in:tourist_attraction,restaurant,lodging'],
        ]);

        $key = config('services.opentripmap.key');

        if (blank($key)) {
            return $this->serviceUnavailableResponse();
        }

        try {
            $geonameResponse = Http::timeout(10)->get('https://api.opentripmap.com/0.1/en/places/geoname', [
                'name' => $validated['query'],
                'apikey' => $key,
            ]);
        } catch (ConnectionException) {
            return $this->serviceUnavailableResponse();
        }

        if (! $geonameResponse->successful()) {
            return $this->serviceUnavailableResponse();
        }

        $geoname = $geonameResponse->json();
        $lat = $geoname['lat'] ?? null;
        $lng = $geoname['lon'] ?? null;

        if ($lat === null || $lng === null) {
            return $this->serviceUnavailableResponse();
        }

        try {
            $placesResponse = Http::timeout(10)->get('https://api.opentripmap.com/0.1/en/places/radius', [
                'radius' => 10000,
                'lon' => $lng,
                'lat' => $lat,
                'kinds' => $this->mapPlaceType($validated['type']),
                'limit' => 6,
                'format' => 'json',
                'apikey' => $key,
            ]);
        } catch (ConnectionException) {
            return $this->serviceUnavailableResponse();
        }

        if (! $placesResponse->successful()) {
            return $this->serviceUnavailableResponse();
        }

        $places = collect($placesResponse->json())
            ->take(6)
            ->map(fn (array $place): array => [
                'name' => $place['name'] ?? '',
                'address' => $this->formatAddress($place['address'] ?? []),
                'rating' => null,
                'user_ratings_total' => null,
                'photo_url' => null,
                'place_id' => $place['xid'] ?? '',
            ])
            ->values();

        return response()->json($places);
    }

    private function mapPlaceType(string $type): string
    {
        return match ($type) {
            'tourist_attraction' => 'interesting_places',
            'restaurant' => 'restaurants',
            'lodging' => 'hotels',
        };
    }

    /**
     * @param  array<string, mixed>  $address
     */
    private function formatAddress(array $address): ?string
    {
        $parts = array_filter([
            $address['road'] ?? null,
            $address['suburb'] ?? null,
            $address['city'] ?? null,
            $address['state'] ?? null,
            $address['country'] ?? null,
        ]);

        return $parts === [] ? null : implode(', ', $parts);
    }

    private function serviceUnavailableResponse(): JsonResponse
    {
        return response()->json([
            'message' => 'Serviço temporariamente indisponível',
        ], 503);
    }
}
