<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Checklist;
use App\Models\ChecklistItem;
use App\Models\Trip;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChecklistController extends Controller
{
    public function show(Request $request, Trip $trip): JsonResponse
    {
        if (! $this->userOwnsTrip($request, $trip)) {
            return $this->forbiddenResponse();
        }

        return response()->json($this->checklistForTrip($trip)->load([
            'checklistItems' => fn ($query) => $query->orderBy('sort_order'),
        ]));
    }

    public function storeItem(Request $request, Trip $trip): JsonResponse
    {
        if (! $this->userOwnsTrip($request, $trip)) {
            return $this->forbiddenResponse();
        }

        $validated = $request->validate([
            'label' => ['required', 'string', 'max:200'],
            'sort_order' => ['nullable', 'integer'],
        ]);

        $item = $this->checklistForTrip($trip)->checklistItems()->create($validated + [
            'is_checked' => false,
        ]);

        return response()->json($item, 201);
    }

    public function updateItem(Request $request, Trip $trip, ChecklistItem $item): JsonResponse
    {
        if (! $this->userOwnsTrip($request, $trip)) {
            return $this->forbiddenResponse();
        }

        if (! $this->itemBelongsToTrip($item, $trip)) {
            return $this->notFoundResponse();
        }

        $validated = $request->validate([
            'label' => ['sometimes', 'nullable', 'string', 'max:200'],
            'is_checked' => ['sometimes', 'nullable', 'boolean'],
        ]);

        $item->update($validated);

        return response()->json($item->fresh());
    }

    public function destroyItem(Request $request, Trip $trip, ChecklistItem $item): JsonResponse
    {
        if (! $this->userOwnsTrip($request, $trip)) {
            return $this->forbiddenResponse();
        }

        if (! $this->itemBelongsToTrip($item, $trip)) {
            return $this->notFoundResponse();
        }

        $item->delete();

        return response()->json([
            'message' => 'Item eliminado',
        ]);
    }

    private function checklistForTrip(Trip $trip): Checklist
    {
        return $trip->checklist()->firstOrCreate();
    }

    private function itemBelongsToTrip(ChecklistItem $item, Trip $trip): bool
    {
        return $item->checklist()->where('trip_id', $trip->id)->exists();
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
