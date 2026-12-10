<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Informe Agrupado de Procedimientos ({{ $procedures->count() }}) - BuinSeguro</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body {
            font-family: 'Inter', 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            -webkit-font-smoothing: antialiased;
        }
        .cad-watermark-corner {
            pointer-events: none;
            user-select: none;
            position: absolute;
            right: 5px;
            bottom: 5px;
            font-size: 8px;
            font-weight: 700;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            color: rgba(255, 255, 255, 0.80);
            background: rgba(15, 23, 42, 0.40);
            padding: 2px 5px;
            border-radius: 3px;
            line-height: 1.2;
        }
        .avoid-break {
            break-inside: avoid;
            page-break-inside: avoid;
        }
        @page {
            size: letter portrait;
            margin: 11mm 13mm;
        }
        @media print {
            .no-print { display: none !important; }
            html, body {
                background: #ffffff !important;
                margin: 0 !important;
                padding: 0 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .print-sheet {
                box-shadow: none !important;
                border: none !important;
                border-radius: 0 !important;
                margin: 0 !important;
                padding: 0 !important;
                max-width: 100% !important;
                width: 100% !important;
            }
            .page-break {
                page-break-after: always;
                break-after: page;
            }
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-900 py-6 px-4"
      x-data="{ watermark: {{ $watermark ? 'true' : 'false' }} }">

    {{-- BARRA SUPERIOR DE IMPRESIÓN (NO SE IMPRIME) --}}
    <div class="no-print max-w-[816px] mx-auto mb-5 flex flex-wrap justify-between items-center gap-3 bg-[#1D1F59] text-white p-3.5 rounded-lg shadow">
        <div class="flex items-center gap-3">
            <a href="{{ route('reports.operator') }}" class="text-xs font-semibold text-slate-300 hover:text-white">
                ← Volver a Mis Gestiones
            </a>
            <span class="text-white/25">|</span>
            <span class="text-xs font-semibold text-[#C5DF81]">Informe Agrupado (Carta): {{ $procedures->count() }} procedimiento(s)</span>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-200 cursor-pointer select-none bg-white/10 px-3 py-1.5 rounded-md border border-white/15">
                <input type="checkbox" x-model="watermark" class="rounded border-slate-400 text-emerald-500 focus:ring-emerald-400">
                <span>Marca de agua en evidencias</span>
            </label>

            <button onclick="window.print()" class="bg-[#94C11E] hover:bg-[#C5DF81] text-[#08080A] font-bold text-xs py-2 px-4 rounded shadow flex items-center gap-1.5 transition">
                🖨️ Imprimir / Guardar PDF (Carta)
            </button>
        </div>
    </div>

    {{-- PORTADA / HOJA RESUMEN DEL LOTE --}}
    <div class="print-sheet page-break max-w-[816px] mx-auto bg-white shadow-md border border-slate-200 rounded-lg p-7 mb-6">
        {{-- Encabezado Corporativo con Logo --}}
        <div class="flex justify-between items-center border-b-2 border-[#1D1F59] pb-3.5 mb-5 gap-4">
            <div class="flex items-center gap-3.5">
                <img src="{{ asset('escudo.svg') }}" alt="Escudo Buin Seguro" class="h-12 w-auto object-contain shrink-0">
                <div>
                    <p class="text-[10px] font-semibold uppercase tracking-[0.16em] text-slate-500">
                        Ilustre Municipalidad de Buin · Dirección de Seguridad Pública
                    </p>
                    <h1 class="text-lg font-bold tracking-tight text-[#1D1F59] leading-snug">
                        Buin Seguro — Informe Agrupado de Procedimientos
                    </h1>
                    <p class="text-[11px] font-medium text-slate-500">
                        Central de Despacho y Monitoreo Operativo (MiniCAD)
                    </p>
                </div>
            </div>
            <div class="text-right shrink-0">
                <span class="inline-block bg-[#1D1F59] text-white px-2.5 py-0.5 rounded font-mono font-bold text-[11px] tracking-wider">
                    {{ $procedures->count() }} FOLIO(S)
                </span>
                <p class="text-[10px] text-slate-500 mt-1 font-mono">{{ now()->format('d/m/Y H:i') }}</p>
            </div>
        </div>

        {{-- Datos del Operador Emisor y Parámetros --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-5 bg-slate-50 border border-slate-200 rounded-lg p-3.5 text-xs avoid-break">
            <div>
                <span class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500">Operador que Exporta</span>
                <span class="font-bold text-slate-900 text-xs block mt-0.5">{{ auth()->user()->name }}</span>
                <span class="text-[10px] text-slate-500">
                    {{ auth()->user()->roles->first()?->name ?? 'Operador' }}
                    @if(auth()->user()->extension)
                        · Anexo {{ auth()->user()->extension }}
                    @endif
                </span>
            </div>
            <div>
                <span class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500">Período Consultado</span>
                <span class="font-semibold text-slate-800 block mt-0.5 font-mono text-[11px]">
                    {{ $from ? \Carbon\Carbon::parse($from)->format('d/m/Y') : 'Inicio' }} — {{ $to ? \Carbon\Carbon::parse($to)->format('d/m/Y') : 'Hoy' }}
                </span>
                <span class="text-[10px] text-slate-500">Casos con intervención del operador</span>
            </div>
            <div>
                <span class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500">Fecha de Emisión</span>
                <span class="font-semibold text-slate-800 block mt-0.5 font-mono text-[11px]">{{ now()->format('d/m/Y H:i:s') }}</span>
                <span class="text-[10px] text-slate-500">Documento de respaldo oficial</span>
            </div>
        </div>

        <h2 class="text-[11px] font-bold uppercase tracking-wider text-[#1D1F59] border-b border-slate-200 pb-1.5 mb-2.5">
            Índice de Procedimientos Incluidos
        </h2>
        <table class="min-w-full text-[11px] border border-slate-200">
            <thead>
                <tr class="bg-slate-100 text-slate-700 uppercase font-semibold border-b border-slate-200 text-[10px] tracking-wider">
                    <th class="py-1.5 px-2.5 text-left">Folio</th>
                    <th class="py-1.5 px-2.5 text-left">Fecha / Hora</th>
                    <th class="py-1.5 px-2.5 text-left">Sector / Dirección</th>
                    <th class="py-1.5 px-2.5 text-left">Categoría</th>
                    <th class="py-1.5 px-2.5 text-center">Estado</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @foreach($procedures as $item)
                    <tr class="avoid-break">
                        <td class="py-1.5 px-2.5 font-mono font-bold text-[#1D1F59] whitespace-nowrap">#{{ str_pad($item->id, 6, '0', STR_PAD_LEFT) }}</td>
                        <td class="py-1.5 px-2.5 font-mono text-slate-600 whitespace-nowrap">{{ $item->created_at->format('d/m/Y H:i') }}</td>
                        <td class="py-1.5 px-2.5 text-slate-800">{{ $item->sector->name ?? 'N/A' }} — {{ $item->exact_address }}</td>
                        <td class="py-1.5 px-2.5 font-semibold text-slate-800">{{ $item->procedureType->name ?? 'N/A' }}</td>
                        <td class="py-1.5 px-2.5 text-center font-semibold text-slate-700 whitespace-nowrap">{{ $item->status }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{-- FICHAS INDIVIDUALES EN FORMATO CARTA --}}
    @foreach($procedures as $procedure)
        <div class="print-sheet {{ ! $loop->last ? 'page-break mb-6' : '' }} max-w-[816px] mx-auto bg-white shadow-md border border-slate-200 rounded-lg p-7">
            {{-- Encabezado Corporativo Compacto --}}
            <div class="flex justify-between items-center border-b-2 border-[#1D1F59] pb-3 mb-4 gap-4">
                <div class="flex items-center gap-3">
                    <img src="{{ asset('escudo.svg') }}" alt="Escudo Buin Seguro" class="h-10 w-auto object-contain shrink-0">
                    <div>
                        <p class="text-[9.5px] font-semibold uppercase tracking-[0.14em] text-slate-500">
                            Ilustre Municipalidad de Buin · Dirección de Seguridad Pública
                        </p>
                        <h2 class="text-sm font-bold tracking-wide text-[#1D1F59] uppercase leading-tight">
                            Ficha de Procedimiento
                        </h2>
                    </div>
                </div>
                <div class="text-right shrink-0">
                    <span class="inline-block bg-[#1D1F59] text-white px-2.5 py-0.5 rounded font-mono font-bold text-[11px] tracking-wider">
                        FOLIO #{{ str_pad($procedure->id, 6, '0', STR_PAD_LEFT) }}
                    </span>
                    <p class="text-[10px] font-semibold uppercase text-slate-600 mt-1">
                        Estado: {{ $procedure->status }}
                    </p>
                </div>
            </div>

            {{-- Antecedentes y Unidad (compacto para Carta) --}}
            <div class="grid grid-cols-2 gap-3 mb-4 text-[11px] avoid-break">
                <div class="border border-slate-200 rounded-md p-3 bg-slate-50/50 space-y-1">
                    <div class="text-[10px] font-bold uppercase tracking-wider text-[#1D1F59] border-b border-slate-200 pb-1 mb-1.5">
                        Antecedentes del Procedimiento
                    </div>
                    <div><span class="font-semibold text-slate-500">Categoría:</span> <span class="font-bold text-slate-900">{{ $procedure->procedureType->name ?? 'N/A' }}</span></div>
                    <div><span class="font-semibold text-slate-500">Sector:</span> {{ $procedure->sector->name ?? 'N/A' }}</div>
                    <div><span class="font-semibold text-slate-500">Dirección:</span> {{ $procedure->exact_address }}</div>
                    <div><span class="font-semibold text-slate-500">Recepción:</span> <span class="font-mono">{{ $procedure->created_at->format('d/m/Y H:i:s') }}</span></div>
                    <div><span class="font-semibold text-slate-500">Operador:</span> {{ $procedure->user->name ?? 'Sistema' }}</div>
                    @if($procedure->derived_to)
                        <div><span class="font-semibold text-slate-500">Derivado a:</span> <span class="font-bold text-indigo-800">{{ $procedure->derived_to }}</span> {{ $procedure->external_reference ? "({$procedure->external_reference})" : '' }}</div>
                    @endif
                    @if($procedure->closure_resolution)
                        <div><span class="font-semibold text-slate-500">Resolución Cierre:</span> <span class="font-bold text-emerald-800">{{ $procedure->closure_resolution }}</span></div>
                    @endif
                </div>
                <div class="border border-slate-200 rounded-md p-3 bg-slate-50/50 space-y-1">
                    <div class="text-[10px] font-bold uppercase tracking-wider text-[#1D1F59] border-b border-slate-200 pb-1 mb-1.5">
                        Informante y Respuesta Operativa
                    </div>
                    <div><span class="font-semibold text-slate-500">Informante:</span> {{ $procedure->caller_name ?: 'Anónimo' }}</div>
                    <div><span class="font-semibold text-slate-500">Teléfono:</span> <span class="font-mono">{{ $procedure->caller_phone ?: 'No registrado' }}</span></div>
                    <div><span class="font-semibold text-slate-500">Móvil Asignado:</span> <span class="font-bold text-slate-900">{{ $procedure->device->name ?? 'Sin asignar' }}</span></div>
                    <div><span class="font-semibold text-slate-500">Despacho:</span> {{ $procedure->dispatched_at ? $procedure->dispatched_at->format('H:i:s').' ('.$procedure->dispatch_minutes.' min)' : 'Sin despacho' }}</div>
                    <div><span class="font-semibold text-slate-500">Llegada:</span> {{ $procedure->arrived_at ? $procedure->arrived_at->format('H:i:s').' ('.$procedure->arrival_minutes.' min)' : 'Sin registro' }}</div>
                    <div><span class="font-semibold text-slate-500">Cierre:</span> <span class="font-mono">{{ $procedure->closed_at ? $procedure->closed_at->format('d/m/Y H:i:s') : 'En curso' }}</span></div>
                </div>
            </div>

            {{-- Bitácora Cronológica --}}
            <div class="mb-4">
                <h3 class="text-[10.5px] font-bold uppercase tracking-wider text-[#1D1F59] border-b border-slate-300 pb-1 mb-2">
                    Bitácora Cronológica de Actuaciones ({{ $procedure->logs->count() }})
                </h3>
                <table class="min-w-full text-[10.5px] border border-slate-200">
                    <thead>
                        <tr class="bg-slate-100 text-slate-700 uppercase font-semibold border-b border-slate-200 text-[9.5px]">
                            <th class="py-1.5 px-2 text-left w-28">Fecha / Hora</th>
                            <th class="py-1.5 px-2 text-left w-36">Acción</th>
                            <th class="py-1.5 px-2 text-left">Detalle</th>
                            <th class="py-1.5 px-2 text-left w-28">Funcionario</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach($procedure->logs->sortBy('created_at') as $log)
                            <tr class="avoid-break">
                                <td class="py-1 px-2 font-mono text-slate-600 whitespace-nowrap">{{ $log->created_at->format('d/m/Y H:i') }}</td>
                                <td class="py-1 px-2 font-semibold text-slate-800">{{ $log->action_type }}</td>
                                <td class="py-1 px-2 text-slate-700">{{ $log->description }}</td>
                                <td class="py-1 px-2 text-slate-600">{{ $log->user->name ?? 'Sistema' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Evidencias Fotográficas --}}
            @if($procedure->evidences->count() > 0)
                <div class="avoid-break">
                    <h3 class="text-[10.5px] font-bold uppercase tracking-wider text-[#1D1F59] border-b border-slate-300 pb-1 mb-2">
                        Registro Fotográfico ({{ $procedure->evidences->count() }})
                    </h3>
                    <div class="grid grid-cols-3 gap-2.5">
                        @foreach($procedure->evidences as $ev)
                            <div class="border border-slate-200 rounded p-1 text-center avoid-break">
                                <div class="relative overflow-hidden rounded mb-1">
                                    <img src="{{ asset('storage/' . $ev->file_path) }}" class="w-full h-28 object-cover">
                                    <div x-show="watermark" class="cad-watermark-corner">
                                        BUIN SEGURO · #{{ str_pad($procedure->id, 6, '0', STR_PAD_LEFT) }}
                                    </div>
                                </div>
                                <span class="text-[9px] text-slate-500 block font-mono">
                                    {{ $ev->created_at->format('d/m/Y H:i') }} · {{ $ev->user->name ?? '' }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    @endforeach
</body>
</html>
