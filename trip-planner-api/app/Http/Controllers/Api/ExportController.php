<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Trip;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ExportController extends Controller
{
    public function pdf(Request $request, Trip $trip)
    {
        if (! $this->userOwnsTrip($request, $trip)) {
            return $this->forbiddenResponse();
        }

        try {
            set_time_limit(120);

            $trip = $this->loadTripRelations($trip);

            $pdf = Pdf::loadView('exports.trip-pdf', [
                'trip' => $trip,
                'activitiesByDate' => $trip->activities->groupBy('activity_date'),
            ])->setPaper('a4');

            return response($pdf->output(), 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="trip.pdf"',
                'Access-Control-Expose-Headers' => 'Content-Disposition',
            ]);
        } catch (Throwable) {
            return response()->json([
                'message' => 'Erro ao gerar PDF',
            ], 503);
        }
    }

    public function csv(Request $request, Trip $trip): StreamedResponse|JsonResponse
    {
        if (! $this->userOwnsTrip($request, $trip)) {
            return $this->forbiddenResponse();
        }

        set_time_limit(120);

        $trip = $this->loadTripRelations($trip);
        $filename = $this->filename($trip, 'csv');

        return response()->streamDownload(function () use ($trip): void {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, ['INFO DA VIAGEM']);
            fputcsv($handle, ['Nome', 'Destino', 'Data Início', 'Data Fim', 'Descrição']);
            fputcsv($handle, [
                $trip->name,
                $trip->destination,
                $trip->start_date,
                $trip->end_date,
                $trip->description,
            ]);

            fputcsv($handle, []);
            fputcsv($handle, ['ITINERÁRIO']);
            fputcsv($handle, ['Data', 'Título', 'Descrição']);

            foreach ($trip->activities as $activity) {
                fputcsv($handle, [
                    $activity->activity_date,
                    $activity->title,
                    $activity->description,
                ]);
            }

            fputcsv($handle, []);
            fputcsv($handle, ['ORÇAMENTO']);
            fputcsv($handle, ['Total', 'Moeda']);
            fputcsv($handle, [
                $trip->budget?->total_amount ?? 0,
                $trip->budget?->currency ?? 'EUR',
            ]);
            fputcsv($handle, ['Categoria', 'Valor Planeado']);

            foreach ($trip->budget?->budgetCategories ?? [] as $category) {
                fputcsv($handle, [
                    $category->name,
                    $category->planned_amount,
                ]);
            }

            fputcsv($handle, []);
            fputcsv($handle, ['CHECKLIST']);
            fputcsv($handle, ['Item', 'Estado']);

            foreach ($trip->checklist?->checklistItems ?? [] as $item) {
                fputcsv($handle, [
                    $item->label,
                    $item->is_checked ? 'concluído' : 'pendente',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Access-Control-Expose-Headers' => 'Content-Disposition',
        ]);
    }

    private function loadTripRelations(Trip $trip): Trip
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

    private function filename(Trip $trip, string $extension): string
    {
        $name = str($trip->name)
            ->ascii()
            ->lower()
            ->replaceMatches('/[^a-z0-9]+/', '-')
            ->trim('-')
            ->value();

        return 'viagem-'.($name ?: $trip->id).'.'.$extension;
    }
}
