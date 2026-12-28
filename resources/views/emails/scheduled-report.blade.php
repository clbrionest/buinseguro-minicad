<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>{{ $report->name }}</title>
</head>
<body style="font-family: Arial, Helvetica, sans-serif; background: #f1f5f9; color: #0f172a; margin: 0; padding: 24px;">
    <div style="max-width: 760px; margin: 0 auto; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden;">
        <div style="background: #1B1D56; color: #ffffff; padding: 20px 24px;">
            <div style="font-size: 11px; text-transform: uppercase; letter-spacing: 1px; color: #B4E50D; font-weight: bold;">
                Buin Seguro · Reporte Programado CAD
            </div>
            <h1 style="margin: 6px 0 4px; font-size: 20px;">{{ $report->name }}</h1>
            <div style="font-size: 12px; color: #cbd5e1;">
                Período: {{ \Carbon\Carbon::parse($startDate)->format('d/m/Y') }} al {{ \Carbon\Carbon::parse($endDate)->format('d/m/Y') }}
                · Generado: {{ $generatedAt->format('d/m/Y H:i') }}
            </div>
        </div>

        <div style="padding: 20px 24px;">
            @if($report->description)
                <p style="font-size: 13px; color: #475569; margin-top: 0;">{{ $report->description }}</p>
            @endif

            @if(!empty($sections['kpis']))
                <table width="100%" cellpadding="8" cellspacing="0" style="border-collapse: collapse; margin-bottom: 18px;">
                    <tr>
                        <td style="background: #f8fafc; border: 1px solid #e2e8f0; text-align: center;">
                            <div style="font-size: 10px; text-transform: uppercase; color: #64748b; font-weight: bold;">Total Casos</div>
                            <div style="font-size: 22px; font-weight: bold; color: #1B1D56;">{{ $stats['totalCases'] }}</div>
                        </td>
                        <td style="background: #f8fafc; border: 1px solid #e2e8f0; text-align: center;">
                            <div style="font-size: 10px; text-transform: uppercase; color: #64748b; font-weight: bold;">Cerrados</div>
                            <div style="font-size: 22px; font-weight: bold; color: #16835D;">{{ $stats['closedCases'] }}</div>
                        </td>
                        <td style="background: #f8fafc; border: 1px solid #e2e8f0; text-align: center;">
                            <div style="font-size: 10px; text-transform: uppercase; color: #64748b; font-weight: bold;">SLA Despacho</div>
                            <div style="font-size: 20px; font-weight: bold; color: #0f172a;">{{ !is_null($stats['avgDispatchSla']) ? $stats['avgDispatchSla'].' min' : 'S/D' }}</div>
                        </td>
                        <td style="background: #f8fafc; border: 1px solid #e2e8f0; text-align: center;">
                            <div style="font-size: 10px; text-transform: uppercase; color: #64748b; font-weight: bold;">SLA Arribo</div>
                            <div style="font-size: 20px; font-weight: bold; color: #0f172a;">{{ !is_null($stats['avgArrivalSla']) ? $stats['avgArrivalSla'].' min' : 'S/D' }}</div>
                        </td>
                    </tr>
                </table>
            @endif

            @if(!empty($sections['breakdowns']) && !empty($stats['typeLabels']))
                <h2 style="font-size: 13px; text-transform: uppercase; color: #334155; border-bottom: 1px solid #e2e8f0; padding-bottom: 6px;">
                    Principales Tipos de Incidente
                </h2>
                <ul style="font-size: 12px; color: #334155; padding-left: 18px; margin-bottom: 18px;">
                    @foreach(array_slice($stats['typeLabels'], 0, 8) as $idx => $label)
                        <li><strong>{{ $label }}:</strong> {{ $stats['typeValues'][$idx] ?? 0 }}</li>
                    @endforeach
                </ul>
            @endif

            @if(!empty($sections['procedures_table']))
                <h2 style="font-size: 13px; text-transform: uppercase; color: #334155; border-bottom: 1px solid #e2e8f0; padding-bottom: 6px;">
                    Detalle de Procedimientos ({{ $procedures->count() }})
                </h2>
                <table width="100%" cellpadding="6" cellspacing="0" style="border-collapse: collapse; font-size: 11px;">
                    <thead>
                        <tr style="background: #0f172a; color: #ffffff; text-align: left;">
                            <th style="padding: 6px;">Folio</th>
                            <th style="padding: 6px;">Fecha</th>
                            <th style="padding: 6px;">Sector / Dirección</th>
                            <th style="padding: 6px;">Tipo</th>
                            <th style="padding: 6px;">Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($procedures->take(50) as $proc)
                            @php
                                $address = !empty($sections['mask_sensitive'])
                                    ? \App\Models\Procedure::maskSensitiveText((string) $proc->exact_address)
                                    : $proc->exact_address;
                            @endphp
                            <tr style="border-bottom: 1px solid #e2e8f0;">
                                <td style="padding: 6px; font-weight: bold;">#{{ $proc->id }}{{ $proc->is_high_relevance ? ' ★' : '' }}</td>
                                <td style="padding: 6px;">{{ $proc->created_at->format('d/m/Y H:i') }}</td>
                                <td style="padding: 6px;"><strong>{{ $proc->sector->name ?? 'N/A' }}</strong><br>{{ $address }}</td>
                                <td style="padding: 6px;">{{ $proc->procedureType->name ?? 'N/A' }}</td>
                                <td style="padding: 6px;">{{ $proc->status }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" style="padding: 12px; text-align: center; color: #64748b;">
                                    Sin procedimientos en este período.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            @endif
        </div>
    </div>
</body>
</html>
