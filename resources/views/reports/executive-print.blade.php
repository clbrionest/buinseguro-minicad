<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resumen Ejecutivo de Estadísticas — Buin Seguro</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=encode-sans:400,500,600,700,800|ubuntu-mono:400,700&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css'])
    <style>
        body {
            font-family: 'Encode Sans', 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            -webkit-font-smoothing: antialiased;
        }
        .avoid-break { break-inside: avoid; page-break-inside: avoid; }
        @page { size: letter portrait; margin: 11mm 13mm; }
        @media print {
            .no-print { display: none !important; }
            html, body { background: #fff !important; margin: 0 !important; padding: 0 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .print-sheet { box-shadow: none !important; border: none !important; margin: 0 !important; padding: 0 !important; max-width: 100% !important; }
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-900 py-6 px-4">

    <div class="no-print max-w-[816px] mx-auto mb-4 flex justify-between items-center bg-[#1D1F59] text-white p-3 rounded-lg shadow">
        <a href="{{ route('reports.index') }}" class="text-xs font-semibold text-slate-300 hover:text-white">← Volver a Estadísticas</a>
        <button onclick="window.print()" class="bg-[#94C11E] hover:bg-[#C5DF81] text-[#08080A] font-bold text-xs py-2 px-4 rounded shadow">
            🖨️ Imprimir / Guardar PDF (Carta)
        </button>
    </div>

    <div class="print-sheet max-w-[816px] mx-auto bg-white shadow-md border border-slate-200 rounded-lg p-7 space-y-5">
        {{-- Encabezado Corporativo --}}
        <div class="flex justify-between items-center border-b-2 border-[#1D1F59] pb-3.5 gap-4">
            <div class="flex items-center gap-3.5">
                <img src="{{ asset('escudo.svg') }}" alt="Escudo Buin Seguro" class="h-12 w-auto object-contain shrink-0">
                <div>
                    <p class="text-[10px] font-semibold uppercase tracking-[0.15em] text-slate-500">
                        Ilustre Municipalidad de Buin · Dirección de Seguridad Pública
                    </p>
                    <h1 class="text-base font-bold text-[#1D1F59]">
                        Resumen Ejecutivo de Estadísticas Operativas
                    </h1>
                    <p class="text-[11px] text-slate-500 font-mono">
                        Período: {{ \Carbon\Carbon::parse($startDate)->format('d/m/Y') }} — {{ \Carbon\Carbon::parse($endDate)->format('d/m/Y') }}
                    </p>
                </div>
            </div>
            <div class="text-right text-[10px] text-slate-500 font-mono">
                <div class="font-bold text-slate-800">{{ auth()->user()->name }}</div>
                <div>Emitido: {{ now()->format('d/m/Y H:i') }}</div>
            </div>
        </div>

        {{-- KPIs --}}
        <div class="grid grid-cols-5 gap-2.5 text-center avoid-break">
            <div class="border border-slate-200 rounded-lg p-2.5 bg-slate-50">
                <div class="text-[9.5px] font-bold uppercase text-slate-500">Procedimientos</div>
                <div class="text-lg font-black text-[#1D1F59] font-mono">{{ $stats['totalCases'] }}</div>
            </div>
            <div class="border border-slate-200 rounded-lg p-2.5 bg-slate-50">
                <div class="text-[9.5px] font-bold uppercase text-slate-500">Cerrados</div>
                <div class="text-lg font-black text-emerald-700 font-mono">{{ $stats['closedCases'] }}</div>
            </div>
            <div class="border border-slate-200 rounded-lg p-2.5 bg-slate-50">
                <div class="text-[9.5px] font-bold uppercase text-slate-500">SLA Despacho</div>
                <div class="text-lg font-black text-slate-800 font-mono">{{ ! is_null($stats['avgDispatchSla']) ? $stats['avgDispatchSla'].'m' : 'S/D' }}</div>
            </div>
            <div class="border border-slate-200 rounded-lg p-2.5 bg-slate-50">
                <div class="text-[9.5px] font-bold uppercase text-slate-500">SLA Arribo</div>
                <div class="text-lg font-black text-slate-800 font-mono">{{ ! is_null($stats['avgArrivalSla']) ? $stats['avgArrivalSla'].'m' : 'S/D' }}</div>
            </div>
            <div class="border border-slate-200 rounded-lg p-2.5 bg-slate-50">
                <div class="text-[9.5px] font-bold uppercase text-slate-500">Llamados</div>
                <div class="text-lg font-black text-indigo-800 font-mono">{{ $stats['totalCalls'] }}</div>
            </div>
        </div>

        {{-- Distribución por Sector y Top Tipos --}}
        <div class="grid grid-cols-2 gap-4 text-[11px] avoid-break">
            <div class="border border-slate-200 rounded-lg p-3">
                <h2 class="text-[10px] font-bold uppercase tracking-wider text-[#1D1F59] border-b border-slate-200 pb-1 mb-2">Por Sector</h2>
                <table class="min-w-full">
                    <tbody class="divide-y divide-slate-100">
                        @foreach($stats['sectorLabels'] as $i => $sName)
                            <tr>
                                <td class="py-1 text-slate-800">{{ $sName }}</td>
                                <td class="py-1 text-right font-mono font-bold text-[#1D1F59]">{{ $stats['sectorValues'][$i] ?? 0 }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border border-slate-200 rounded-lg p-3">
                <h2 class="text-[10px] font-bold uppercase tracking-wider text-[#1D1F59] border-b border-slate-200 pb-1 mb-2">Top Tipos de Incidente</h2>
                <table class="min-w-full">
                    <tbody class="divide-y divide-slate-100">
                        @foreach($stats['typeLabels'] as $i => $tName)
                            <tr>
                                <td class="py-1 text-slate-800">{{ $tName }}</td>
                                <td class="py-1 text-right font-mono font-bold text-[#1D1F59]">{{ $stats['typeValues'][$i] ?? 0 }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Derivaciones Externas y Operadores --}}
        <div class="grid grid-cols-2 gap-4 text-[11px] avoid-break">
            <div class="border border-slate-200 rounded-lg p-3">
                <h2 class="text-[10px] font-bold uppercase tracking-wider text-[#1D1F59] border-b border-slate-200 pb-1 mb-2">Derivaciones Externas</h2>
                @forelse($stats['derivationsTop'] as $agency => $cnt)
                    <div class="flex justify-between py-1 border-b border-slate-100 last:border-0">
                        <span>{{ $agency }}</span>
                        <span class="font-mono font-bold">{{ $cnt }}</span>
                    </div>
                @empty
                    <p class="text-slate-400 italic">Sin derivaciones en el período.</p>
                @endforelse
            </div>

            <div class="border border-slate-200 rounded-lg p-3">
                <h2 class="text-[10px] font-bold uppercase tracking-wider text-[#1D1F59] border-b border-slate-200 pb-1 mb-2">Gestión por Operador</h2>
                @forelse($stats['operatorStats'] as $op)
                    <div class="flex justify-between py-1 border-b border-slate-100 last:border-0">
                        <span>{{ $op->operator_name }}</span>
                        <span class="font-mono font-bold">{{ $op->total }} ({{ $op->closed_total }} cerrados)</span>
                    </div>
                @empty
                    <p class="text-slate-400 italic">Sin registros.</p>
                @endforelse
            </div>
        </div>
    </div>
</body>
</html>
