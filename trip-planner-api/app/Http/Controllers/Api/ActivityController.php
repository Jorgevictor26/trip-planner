<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Trip;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ActivityController extends Controller
{
    public function index(Request $request, Trip $trip): JsonResponse
    {
        if (! $this->userOwnsTrip($request, $trip)) {
            return $this->forbiddenResponse();
        }

        $activities = $trip->activities()
            ->orderBy('activity_date')
            ->orderBy('sort_order')
            ->get();

        return response()->json($activities);
    }

    public function store(Request $request, Trip $trip): JsonResponse
    {
        if (! $this->userOwnsTrip($request, $trip)) {
            return $this->forbiddenResponse();
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'activity_date' => ['required', 'date'],
            'description' => ['nullable', 'string'],
            'sort_order' => ['nullable', 'integer'],
        ]);

        $activity = $trip->activities()->create($validated);

        return response()->json($activity, 201);
    }

    public function update(Request $request, Trip $trip, Activity $activity): JsonResponse
    {
        if (! $this->userOwnsTrip($request, $trip)) {
            return $this->forbiddenResponse();
        }

        if ($activity->trip_id !== $trip->id) {
            return $this->notFoundResponse();
        }

        $validated = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:150'],
            'activity_date' => ['sometimes', 'required', 'date'],
            'description' => ['sometimes', 'nullable', 'string'],
            'sort_order' => ['sometimes', 'nullable', 'integer'],
        ]);

        $activity->update($validated);

        return response()->json($activity->fresh());
    }

    public function destroy(Request $request, Trip $trip, Activity $activity): JsonResponse
    {
        if (! $this->userOwnsTrip($request, $trip)) {
            return $this->forbiddenResponse();
        }

        if ($activity->trip_id !== $trip->id) {
            return $this->notFoundResponse();
        }

        $activity->delete();

        return response()->json([
            'message' => 'Atividade eliminada',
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

    private function notFoundResponse(): JsonResponse
    {
        return response()->json([
            'message' => 'Recurso não encontrado',
        ], 404);
    }
}
