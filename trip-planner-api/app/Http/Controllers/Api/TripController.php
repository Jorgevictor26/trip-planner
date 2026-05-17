<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Budget;
use App\Models\ChecklistItem;
use App\Models\Trip;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TripController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $trips = Trip::query()
            ->where('user_id', $request->user()->id)
            ->withCount('activities')
            ->orderByDesc('start_date')
            ->get()
            ->map(fn (Trip $trip): array => [
                'id' => $trip->id,
                'name' => $trip->name,
                'destination' => $trip->destination,
                'start_date' => $trip->start_date,
                'end_date' => $trip->end_date,
                'description' => $trip->description,
                'activities_count' => $trip->activities_count,
            ]);

        return response()->json($trips);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate($this->storeRules());

        $trip = DB::transaction(function () use ($request, $validated): Trip {
            $trip = Trip::create($validated + [
                'user_id' => $request->user()->id,
            ]);

            Budget::create([
                'trip_id' => $trip->id,
                'total_amount' => 0,
                'currency' => 'EUR',
            ]);

            $checklist = $trip->checklist()->create();

            foreach ($this->defaultChecklistItems() as $index => $label) {
                ChecklistItem::create([
                    'checklist_id' => $checklist->id,
                    'label' => $label,
                    'is_checked' => false,
                    'sort_order' => $index + 1,
                ]);
            }

            return $trip;
        });

        return response()->json($this->loadFullTrip($trip), 201);
    }

    public function show(Request $request, Trip $trip): JsonResponse
    {
        if (! $this->userOwnsTrip($request, $trip)) {
            return $this->forbiddenResponse();
        }

        return response()->json($this->loadFullTrip($trip));
    }

    public function update(Request $request, Trip $trip): JsonResponse
    {
        if (! $this->userOwnsTrip($request, $trip)) {
            return $this->forbiddenResponse();
        }

        $validated = $request->validate($this->updateRules());

        $startDate = CarbonImmutable::parse($validated['start_date'] ?? $trip->start_date);
        $endDate = CarbonImmutable::parse($validated['end_date'] ?? $trip->end_date);

        if ($startDate->gt($endDate)) {
            return response()->json([
                'message' => 'A data de início não pode ser maior que a data de fim.',
            ], 422);
        }

        $trip->update($validated);

        return response()->json($trip->fresh());
    }

    public function destroy(Request $request, Trip $trip): JsonResponse
    {
        if (! $this->userOwnsTrip($request, $trip)) {
            return $this->forbiddenResponse();
        }

        $trip->delete();

        return response()->json([
            'message' => 'Viagem eliminada com sucesso',
        ]);
    }

    /**
     * @return array<string, array<int, string>>
     */
    private function storeRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'destination' => ['required', 'string', 'max:150'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'description' => ['nullable', 'string'],
            'destination_lat' => ['nullable', 'numeric'],
            'destination_lng' => ['nullable', 'numeric'],
        ];
    }

    /**
     * @return array<string, array<int, string>>
     */
    private function updateRules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:150'],
            'destination' => ['sometimes', 'required', 'string', 'max:150'],
            'start_date' => ['sometimes', 'required', 'date'],
            'end_date' => ['sometimes', 'required', 'date', 'after_or_equal:start_date'],
            'description' => ['sometimes', 'nullable', 'string'],
            'destination_lat' => ['sometimes', 'nullable', 'numeric'],
            'destination_lng' => ['sometimes', 'nullable', 'numeric'],
        ];
    }

    /**
     * @return array<int, string>
     */
    private function defaultChecklistItems(): array
    {
        return [
            'Passaporte',
            'Visto',
            'Seguro viagem',
            'Vacinas',
            'Câmbio',
            'Adaptador de tomada',
            'Medicamentos',
            'Carregador',
        ];
    }

    private function loadFullTrip(Trip $trip): Trip
    {
        return $trip->load([
            'activities' => fn ($query) => $query->orderBy('activity_date')->orderBy('sort_order'),
            'budget.budgetCategories',
            'checklist.checklistItems' => fn ($query) => $query->orderBy('sort_order'),
        ]);
    }

    private function userOwnsTrip(Request $request, Trip $trip): bool
    {
        return $trip->user_id === $request->user()->id;
    }

    private function forbiddenResponse(): JsonResponse
    {
        return response()->json([
            'message' => 'Não autorizado',
        ], 403);
    }
}
