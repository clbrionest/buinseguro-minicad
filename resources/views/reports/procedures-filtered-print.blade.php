<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Informe de Búsqueda de Procedimientos — Buin Seguro CAD</title>
    <style>
        @page { size: letter portrait; margin: 12mm; }
        body { font-family: 'Encode Sans', Arial, sans-serif; color: #0f172a; margin: 0; padding: 20px; background: #f8fafc; font-size: 11px; }
        .sheet { max-width: 820px; margin: 0 auto; background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 22px; }
        .header { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #1B1D56; padding-bottom: 12px; margin-bottom: 14px; }
        .brand { display: flex; align-items: center; gap: 12px; }
        .brand img { height: 40px; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th { background: #1B1D56; color: #fff; text-align: left; padding: 6px 8px; font-size: 10px; text-transform: uppercase; }
        td { border-bottom: 1px solid #e2e8f0; padding: 6px 8px; vertical-align: top; }
        .toolbar { max-width: 820px; margin: 0 auto 12px; display: flex; justify-content: flex-end; gap: 8px; }
        .btn { background: #1B1D56; color: #fff; border: 0; border-radius: 6px; padding: 8px 14px; font-weight: 700; font-size: 12px; cursor: pointer; text-decoration: none; }
        @media print { body { background: #fff; padding: 0; } .toolbar { display: none; } .sheet { border: 0; padding: 0; } }
    </style>
</head>
<body>
    <div class="toolbar">
        <a href="{{ route('reports.procedures') }}" class="btn" style="background: #475569;">Volver</a>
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
                    <h1 style="margin: 2px 0 0; font-size: 17px;">Informe de Procedimientos Filtrados</h1>
                </div>
            </div>
            <div style="text-align: right; font-size: 11px; color: #475569;">
                <div><strong>Registros:</strong> {{ $procedures->count() }}</div>
                @if($search !== '')
                    <div><strong>Búsqueda:</strong> "{{ $search }}"</div>
                @endif
                @if($startDate || $endDate)
                    <div><strong>Período:</strong> {{ $startDate ?: 'Inicio' }} — {{ $endDate ?: 'Hoy' }}</div>
                @endif
                <div><strong>Emitido:</strong> {{ now()->format('d/m/Y H:i') }}</div>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Folio</th>
                    <th>Fecha</th>
                    <th>Origen / Sector</th>
                    <th>Tipo / Antecedentes</th>
                    <th>Última Bitácora</th>
                    <th>Estado</th>
                </tr>
            </thead>
            <tbody>
                @forelse($procedures as $proc)
                    @php
                        $meta = collect($proc->formatted_metadata)->map(fn ($m) => "{$m['label']}: {$m['value']}")->join(' · ');
                        $lastLog = $proc->logs->sortByDesc('created_at')->first();
                        $lastLogText = $lastLog ? \Illuminate\Support\Str::limit($lastLog->description, 120) : 'Sin actuaciones';
                        if ($maskSensitive) {
                            $meta = \App\Models\Procedure::maskSensitiveText($meta);
                            $lastLogText = \App\Models\Procedure::maskSensitiveText($lastLogText);
                        }
                    @endphp
                    <tr>
                        <td style="font-weight: 800; white-space: nowrap;">
                            #{{ $proc->id }}@if($proc->is_high_relevance) ★@endif
                        </td>
                        <td style="white-space: nowrap;">{{ $proc->created_at->format('d/m/Y H:i') }}</td>
                        <td>
                            <strong>{{ $proc->sector->name ?? 'N/A' }}</strong><br>
                            <span style="color: #64748b;">{{ $proc->origin->name ?? 'N/A' }}</span><br>
                            {{ $proc->exact_address }}
                        </td>
                        <td>
                            <strong>{{ $proc->procedureType->name ?? 'N/A' }}</strong>
                            @if($meta)
                                <div style="color: #475569; margin-top: 2px;">{{ $meta }}</div>
                            @endif
                        </td>
                        <td style="color: #334155;">{{ $lastLogText }}</td>
                        <td style="white-space: nowrap;">{{ $proc->status }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="text-align: center; color: #64748b; padding: 14px;">
                            Sin procedimientos para los criterios seleccionados.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</body>
</html>
