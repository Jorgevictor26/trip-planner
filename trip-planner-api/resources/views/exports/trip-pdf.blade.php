<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>{{ $trip->name }}</title>
</head>
<body style="font-family: DejaVu Sans, Arial, sans-serif; color: #222; font-size: 12px; line-height: 1.4;">
    <h1 style="font-size: 24px; margin: 0 0 8px;">{{ $trip->name }}</h1>
    <p style="margin: 0 0 4px;"><strong>Destino:</strong> {{ $trip->destination }}</p>
    <p style="margin: 0 0 4px;"><strong>Datas:</strong> {{ $trip->start_date }} a {{ $trip->end_date }}</p>
    <p style="margin: 0 0 20px;"><strong>Descrição:</strong> {{ $trip->description ?: 'Sem descrição' }}</p>

    <h2 style="font-size: 16px; margin: 18px 0 8px; font-weight: bold;">Itinerário</h2>
    @forelse ($activitiesByDate as $date => $activities)
        <h3 style="font-size: 13px; margin: 12px 0 6px;">{{ $date }}</h3>
        <table style="width: 100%; border-collapse: collapse; margin-bottom: 10px;">
            <thead>
                <tr>
                    <th style="border: 1px solid #999; padding: 6px; text-align: left;">Título</th>
                    <th style="border: 1px solid #999; padding: 6px; text-align: left;">Descrição</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($activities as $activity)
                    <tr>
                        <td style="border: 1px solid #999; padding: 6px;">{{ $activity->title }}</td>
                        <td style="border: 1px solid #999; padding: 6px;">{{ $activity->description ?: '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @empty
        <p style="margin: 0 0 12px;">Sem atividades registadas.</p>
    @endforelse

    <h2 style="font-size: 16px; margin: 18px 0 8px; font-weight: bold;">Orçamento</h2>
    @php
        $total = (float) ($trip->budget?->total_amount ?? 0);
        $currency = $trip->budget?->currency ?? 'EUR';
    @endphp
    <p style="margin: 0 0 8px;"><strong>Total:</strong> {{ number_format($total, 2, ',', '.') }} {{ $currency }}</p>
    <table style="width: 100%; border-collapse: collapse; margin-bottom: 14px;">
        <thead>
            <tr>
                <th style="border: 1px solid #999; padding: 6px; text-align: left;">Categoria</th>
                <th style="border: 1px solid #999; padding: 6px; text-align: right;">Valor planeado</th>
                <th style="border: 1px solid #999; padding: 6px; text-align: right;">% do total</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($trip->budget?->budgetCategories ?? [] as $category)
                @php
                    $amount = (float) $category->planned_amount;
                    $percentage = $total > 0 ? ($amount / $total) * 100 : 0;
                @endphp
                <tr>
                    <td style="border: 1px solid #999; padding: 6px;">{{ $category->name }}</td>
                    <td style="border: 1px solid #999; padding: 6px; text-align: right;">{{ number_format($amount, 2, ',', '.') }} {{ $currency }}</td>
                    <td style="border: 1px solid #999; padding: 6px; text-align: right;">{{ number_format($percentage, 1, ',', '.') }}%</td>
                </tr>
            @empty
                <tr>
                    <td colspan="3" style="border: 1px solid #999; padding: 6px;">Sem categorias registadas.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <h2 style="font-size: 16px; margin: 18px 0 8px; font-weight: bold;">Checklist</h2>
    <table style="width: 100%; border-collapse: collapse;">
        <thead>
            <tr>
                <th style="border: 1px solid #999; padding: 6px; text-align: left;">Item</th>
                <th style="border: 1px solid #999; padding: 6px; text-align: left;">Estado</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($trip->checklist?->checklistItems ?? [] as $item)
                <tr>
                    <td style="border: 1px solid #999; padding: 6px;">{{ $item->label }}</td>
                    <td style="border: 1px solid #999; padding: 6px;">{{ $item->is_checked ? 'concluído' : 'pendente' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="2" style="border: 1px solid #999; padding: 6px;">Sem items registados.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
