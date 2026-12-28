<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $report->name }} — Buin Seguro CAD</title>
    <style>
        @page { size: letter portrait; margin: 12mm; }
        body { font-family: 'Encode Sans', Arial, sans-serif; color: #0f172a; margin: 0; padding: 20px; background: #f8fafc; font-size: 12px; }
        .sheet { max-width: 820px; margin: 0 auto; background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 24px; }
        .header { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #1B1D56; padding-bottom: 12px; margin-bottom: 16px; }
        .brand { display: flex; align-items: center; gap: 12px; }
        .brand img { height: 42px; }
        .kpis { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; margin-bottom: 18px; }
        .kpi { border: 1px solid #cbd5e1; border-radius: 8px; padding: 10px; text-align: center; background: #f8fafc; }
        .kpi-label { font-size: 10px; text-transform: uppercase; color: #64748b; font-weight: 700; }
        .kpi-val { font-size: 20px; font-weight: 800; color: #1B1D56; margin-top: 2px; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; font-size: 11px; }
        th { background: #1B1D56; color: #fff; text-align: left; padding: 6px 8px; font-size: 10px; text-transform: uppercase; }
        td { border-bottom: 1px solid #e2e8f0; padding: 6px 8px; vertical-align: top; }
        .toolbar { max-width: 820px; margin: 0 auto 12px; display: flex; justify-content: flex-end; gap: 8px; }
        .btn { background: #1B1D56; color: #fff; border: 0; border-radius: 6px; padding: 8px 14px; font-weight: 700; font-size: 12px; cursor: pointer; text-decoration: none; }
        @media print { body { background: #fff; padding: 0; } .toolbar { display: none; } .sheet { border: 0; padding: 0; } }
    </style>
</head>
<body>
    <div class="toolbar">
        <a href="{{ route('reports.scheduled') }}" class="btn" style="background: #475569;">Volver</a>
        <button type="button" onclick="window.print()" class="btn">Imprimir / Guardar PDF</button>
    </div>

    <div class="sheet">
        <div class="header">
            <div class="brand">
                <img src="{{ asset('images/escudo.svg') }}" alt="Buin Seguro">
                <div>
                    <div style="font-size: 10px; font-weight: 800; color: #2C2E83; text-transform: uppercase; letter-spacing: 0.08em;">
                        Ilustre Municipalidad de Buin · Seguridad Pública
                    </div>
                    <h1 style="margin: 2px 0 0; font-size: 18px; color: #0f172a;">{{ $report->name }}</h1>
                </div>
            </div>
            <div style="text-align: right; font-size: 11px; color: #475569;">
                <div><strong>Período:</strong> {{ \Carbon\Carbon::parse($startDate)->format('d/m/Y') }} — {{ \Carbon\Carbon::parse($endDate)->format('d/m/Y') }}</div>
                <div><strong>Emitido:</strong> {{ $generatedAt->format('d/m/Y H:i') }}</div>
                @if(!empty($report->filters['only_high_relevance']))
                    <div style="color: #b45309; font-weight: 800;">★ Solo Alta Relevancia</div>
                @endif
            </div>
        </div>

        @if($report->description)
            <p style="margin: 0 0 14px; color: #475569;">{{ $report->description }}</p>
        @endif

        @if(!empty($sections['kpis']))
            <div class="kpis">
                <div class="kpi">
                    <div class="kpi-label">Total Procedimientos</div>
                    <div class="kpi-val">{{ $stats['totalCases'] }}</div>
                </div>
                <div class="kpi">
                    <div class="kpi-label">Cerrados</div>
                    <div class="kpi-val" style="color: #16835D;">{{ $stats['closedCases'] }}</div>
                </div>
                <div class="kpi">
                    <div class="kpi-label">SLA Despacho</div>
                    <div class="kpi-val">{{ !is_null($stats['avgDispatchSla']) ? $stats['avgDispatchSla'].'m' : 'S/D' }}</div>
                </div>
                <div class="kpi">
                    <div class="kpi-label">SLA Arribo</div>
                    <div class="kpi-val">{{ !is_null($stats['avgArrivalSla']) ? $stats['avgArrivalSla'].'m' : 'S/D' }}</div>
                </div>
            </div>
        @endif

        @if(!empty($sections['breakdowns']) && !empty($stats['typeLabels']))
            <h2 style="font-size: 12px; text-transform: uppercase; color: #1B1D56; margin: 12px 0 6px;">Desglose por Tipo de Incidente</h2>
            <table>
                <thead>
                    <tr>
                        <th>Tipo de Incidente</th>
                        <th style="width: 90px; text-align: right;">Casos</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach(array_slice($stats['typeLabels'], 0, 10) as $idx => $label)
                        <tr>
                            <td>{{ $label }}</td>
                            <td style="text-align: right; font-weight: 700;">{{ $stats['typeValues'][$idx] ?? 0 }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        @if(!empty($sections['procedures_table']))
            <h2 style="font-size: 12px; text-transform: uppercase; color: #1B1D56; margin: 16px 0 6px;">
                Detalle de Procedimientos ({{ $procedures->count() }})
            </h2>
            <table>
                <thead>
                    <tr>
                        <th>Folio</th>
                        <th>Fecha</th>
                        <th>Origen</th>
                        <th>Sector y Dirección</th>
                        <th>Tipo</th>
                        <th>Estado</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($procedures as $proc)
                        @php
                            $address = !empty($sections['mask_sensitive'])
                                ? \App\Models\Procedure::maskSensitiveText((string) $proc->exact_address)
                                : $proc->exact_address;
                        @endphp
                        <tr>
                            <td style="font-weight: 800; white-space: nowrap;">
                                #{{ $proc->id }}@if($proc->is_high_relevance) ★@endif
                            </td>
                            <td style="white-space: nowrap;">{{ $proc->created_at->format('d/m/Y H:i') }}</td>
                            <td>{{ $proc->origin->name ?? 'N/A' }}</td>
                            <td><strong>{{ $proc->sector->name ?? 'N/A' }}</strong><br>{{ $address }}</td>
                            <td>{{ $proc->procedureType->name ?? 'N/A' }}</td>
                            <td>{{ $proc->status }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align: center; color: #64748b; padding: 14px;">
                                Sin procedimientos para los criterios configurados.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        @endif
    </div>
</body>
</html>
