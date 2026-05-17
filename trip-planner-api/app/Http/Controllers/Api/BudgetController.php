<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Budget;
use App\Models\BudgetCategory;
use App\Models\Trip;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BudgetController extends Controller
{
    public function show(Request $request, Trip $trip): JsonResponse
    {
        if (! $this->userOwnsTrip($request, $trip)) {
            return $this->forbiddenResponse();
        }

        return response()->json($this->budgetForTrip($trip)->load('budgetCategories'));
    }

    public function update(Request $request, Trip $trip): JsonResponse
    {
        if (! $this->userOwnsTrip($request, $trip)) {
            return $this->forbiddenResponse();
        }

        $validated = $request->validate([
            'total_amount' => ['sometimes', 'numeric', 'min:0'],
            'currency' => ['sometimes', 'string', 'max:10'],
        ]);

        $budget = $this->budgetForTrip($trip);
        $budget->update($validated);

        return response()->json($budget->fresh()->load('budgetCategories'));
    }

    public function storeCategory(Request $request, Trip $trip): JsonResponse
    {
        if (! $this->userOwnsTrip($request, $trip)) {
            return $this->forbiddenResponse();
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'planned_amount' => ['required', 'numeric', 'min:0'],
        ]);

        $category = $this->budgetForTrip($trip)->budgetCategories()->create($validated);

        return response()->json($category, 201);
    }

    public function updateCategory(Request $request, Trip $trip, BudgetCategory $category): JsonResponse
    {
        if (! $this->userOwnsTrip($request, $trip)) {
            return $this->forbiddenResponse();
        }

        if (! $this->categoryBelongsToTrip($category, $trip)) {
            return $this->notFoundResponse();
        }

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:100'],
            'planned_amount' => ['sometimes', 'required', 'numeric', 'min:0'],
        ]);

        $category->update($validated);

        return response()->json($category->fresh());
    }

    public function destroyCategory(Request $request, Trip $trip, BudgetCategory $category): JsonResponse
    {
        if (! $this->userOwnsTrip($request, $trip)) {
            return $this->forbiddenResponse();
        }

        if (! $this->categoryBelongsToTrip($category, $trip)) {
            return $this->notFoundResponse();
        }

        $category->delete();

        return response()->json([
            'message' => 'Categoria eliminada',
        ]);
    }

    private function budgetForTrip(Trip $trip): Budget
    {
        return $trip->budget()->firstOrCreate([], [
            'total_amount' => 0,
            'currency' => 'EUR',
        ]);
    }

    private function categoryBelongsToTrip(BudgetCategory $category, Trip $trip): bool
    {
        return $category->budget()->where('trip_id', $trip->id)->exists();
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
