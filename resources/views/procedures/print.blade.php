<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ficha Procedimiento #{{ $procedure->id }} - BuinSeguro</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=encode-sans:400,500,600,700,800|ubuntu-mono:400,700&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body {
            font-family: 'Encode Sans', 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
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
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-900 py-6 px-4"
      x-data="{ watermark: {{ request()->boolean('watermark', true) ? 'true' : 'false' }} }">

    {{-- BARRA SUPERIOR DE IMPRESIÓN (NO SE IMPRIME) --}}
    <div class="no-print max-w-[816px] mx-auto mb-4 flex flex-wrap justify-between items-center gap-3 bg-[#1D1F59] text-white p-3 rounded-lg shadow">
        <div class="flex items-center gap-3">
            <a href="{{ route('procedures.show', $procedure->id) }}" class="text-xs font-semibold text-slate-300 hover:text-white">
                ← Volver al Procedimiento #{{ $procedure->id }}
            </a>
            <span class="text-white/25">|</span>
            <span class="text-xs text-slate-200">Vista Previa de Ficha Oficial (Carta)</span>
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

    {{-- HOJA DE FICHA OFICIAL (FORMATO CARTA) --}}
    <div class="print-sheet max-w-[816px] mx-auto bg-white shadow-md border border-slate-200 rounded-lg p-7">
        
        {{-- ENCABEZADO INSTITUCIONAL CORPORATIVO CON LOGO --}}
        <div class="flex justify-between items-center border-b-2 border-[#1D1F59] pb-3.5 mb-5 gap-4">
            <div class="flex items-center gap-3.5">
                <img src="{{ asset('escudo.svg') }}" alt="Escudo Buin Seguro" class="h-12 w-auto object-contain shrink-0">
                <div>
                    <p class="text-[10px] font-semibold uppercase tracking-[0.15em] text-slate-500">
                        Ilustre Municipalidad de Buin · Dirección de Seguridad Pública
                    </p>
                    <h1 class="text-sm font-bold tracking-wide text-[#1D1F59] uppercase leading-snug">
                        Buin Seguro — Ficha de Procedimiento
                    </h1>
                    <p class="text-[11px] font-medium text-slate-500">
                        Central de Despacho y Monitoreo Operativo (MiniCAD)
                    </p>
                </div>
            </div>
            <div class="text-right shrink-0">
                <span class="inline-block bg-[#1D1F59] text-white px-2.5 py-0.5 rounded font-mono font-bold text-[11px] tracking-wider">
                    FOLIO #{{ str_pad($procedure->id, 6, '0', STR_PAD_LEFT) }}
                </span>
                <p class="text-[10px] text-slate-500 mt-1 font-mono">
                    Emitido: {{ now()->format('d/m/Y H:i') }}
                </p>
                <p class="text-[10px] font-semibold uppercase text-slate-700 mt-0.5">
                    Estado: {{ $procedure->status }}
                </p>
            </div>
        </div>

        {{-- SECCIÓN 1: RESUMEN EJECUTIVO Y TIEMPOS SLA --}}
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-6 bg-gray-50 p-4 rounded border border-gray-200 text-xs">
            <div>
                <span class="block text-gray-500 uppercase font-bold">Hora Recepción</span>
                <span class="text-sm font-black text-gray-900">{{ $procedure->created_at->format('d/m/Y H:i:s') }}</span>
            </div>
            <div>
                <span class="block text-gray-500 uppercase font-bold">Hora Despacho</span>
                <span class="text-sm font-black text-gray-900">
                    {{ $procedure->dispatched_at ? $procedure->dispatched_at->format('H:i:s') . ' (' . $procedure->dispatch_minutes . ' min)' : 'No aplica / Sin despacho' }}
                </span>
            </div>
            <div>
                <span class="block text-gray-500 uppercase font-bold">Llegada Lugar</span>
                <span class="text-sm font-black text-gray-900">
                    {{ $procedure->arrived_at ? $procedure->arrived_at->format('H:i:s') . ' (' . $procedure->arrival_minutes . ' min)' : ($procedure->mobile_arrived_at ? $procedure->mobile_arrived_at->format('H:i:s') . ' (GPS)' : 'Pendiente / Sin registro') }}
                </span>
            </div>
            <div>
                <span class="block text-gray-500 uppercase font-bold">Hora Cierre</span>
                <span class="text-sm font-black text-gray-900">
                    {{ $procedure->closed_at ? $procedure->closed_at->format('d/m/Y H:i:s') : 'En curso' }}
                </span>
            </div>
        </div>

        {{-- SECCIÓN 2: DATOS DEL INCIDENTE Y UBICACIÓN --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
            <div class="border border-gray-300 rounded p-4">
                <h2 class="text-xs font-black uppercase tracking-wider text-gray-700 border-b pb-1.5 mb-3">1. Antecedentes del Procedimiento</h2>
                <div class="space-y-2 text-sm">
                    <div><span class="font-bold text-gray-600">Categoría de Inicio (Llamado):</span> {{ $procedure->initialProcedureType->name ?? ($procedure->procedureType->name ?? 'N/A') }}</div>
                    <div><span class="font-bold text-gray-600">Categoría Operativa Confirmada:</span> <span class="font-black">{{ $procedure->procedureType->name ?? 'N/A' }}</span></div>
                    <div><span class="font-bold text-gray-600">Vía de Ingreso:</span> {{ $procedure->origin->name ?? 'N/A' }} {{ $procedure->is_preventive ? '(Patrullaje Preventivo)' : '' }}</div>
                    <div><span class="font-bold text-gray-600">Sector Jurisdiccional:</span> {{ $procedure->sector->name ?? 'N/A' }}</div>
                    <div><span class="font-bold text-gray-600">Dirección Exacta:</span> {{ $procedure->exact_address }}</div>
                    @if($procedure->address_reference)
                        <div><span class="font-bold text-gray-600">Referencia:</span> {{ $procedure->address_reference }}</div>
                    @endif
                    @if($procedure->latitude && $procedure->longitude)
                        <div><span class="font-bold text-gray-600">Coordenadas Incidente:</span> {{ $procedure->latitude }}, {{ $procedure->longitude }}</div>
                    @endif
                    <div><span class="font-bold text-gray-600">Operador Receptor:</span> {{ $procedure->user->name ?? 'Sistema' }}</div>
                    @if($procedure->derived_to)
                        <div class="pt-1.5 border-t border-gray-200">
                            <span class="font-bold text-gray-600">Derivado a Organismo Externo:</span>
                            <span class="font-black text-indigo-800">{{ $procedure->derived_to }}</span>
                            @if($procedure->external_reference)
                                <span class="text-xs text-gray-600">(Ref: {{ $procedure->external_reference }})</span>
                            @endif
                        </div>
                    @endif
                    @if($procedure->closure_resolution)
                        <div>
                            <span class="font-bold text-gray-600">Resolución de Cierre:</span>
                            <span class="font-black text-emerald-800">{{ $procedure->closure_resolution }}</span>
                        </div>
                    @endif
                </div>
            </div>

            <div class="border border-gray-300 rounded p-4">
                <h2 class="text-xs font-black uppercase tracking-wider text-gray-700 border-b pb-1.5 mb-3">2. Informante y Unidad Asignada</h2>
                <div class="space-y-2 text-sm">
                    <div><span class="font-bold text-gray-600">Nombre Informante:</span> {{ $procedure->caller_name ?: 'Anónimo / No indica' }}</div>
                    <div><span class="font-bold text-gray-600">Teléfono Contacto:</span> {{ $procedure->caller_phone ?: 'No registrado' }}</div>
                    <div><span class="font-bold text-gray-600">RUT / Documento:</span> {{ $procedure->caller_id_document ?: 'No registrado' }}</div>
                    <div class="pt-2 border-t border-gray-200">
                        <span class="font-bold text-gray-600">Móvil Asignado:</span>
                        <span class="font-black">{{ $procedure->device->name ?? 'Sin Asignar' }}</span>
                    </div>
                    @if($procedure->mobile_arrived_at)
                        <div class="text-xs text-gray-700">
                            <span class="font-bold">Georreferencia Arribo Móvil:</span>
                            {{ $procedure->mobile_arrived_at->format('H:i:s') }}
                            @if(!is_null($procedure->mobile_arrival_distance))
                                (Distancia validada: {{ $procedure->mobile_arrival_distance }} m)
                            @endif
                        </div>
                    @endif
                    @if($procedure->patrolAssignment && $procedure->patrolAssignment->crew->count() > 0)
                        <div class="pt-1">
                            <span class="font-bold text-gray-600 block text-xs uppercase mb-1">Tripulación en Turno:</span>
                            <ul class="list-disc list-inside text-xs text-gray-800">
                                @foreach($procedure->patrolAssignment->crew as $member)
                                    <li><strong>{{ $member->name }}</strong> ({{ $member->pivot->role }})</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- SECCIÓN 2B: ANTECEDENTES ESPECÍFICOS / METADATOS DE LA CATEGORÍA --}}
        @php $formattedMeta = $procedure->formatted_metadata; @endphp
        @if(count($formattedMeta) > 0)
            <div class="mb-6 border border-gray-300 rounded p-4 bg-gray-50">
                <h2 class="text-xs font-black uppercase tracking-wider text-gray-700 border-b border-gray-300 pb-1.5 mb-3">
                    Antecedentes Específicos Registrados ({{ $procedure->procedureType->name ?? '' }})
                </h2>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 text-xs">
                    @foreach($formattedMeta as $meta)
                        <div class="bg-white border border-gray-200 rounded p-2">
                            <span class="block text-gray-500 font-bold uppercase text-[10px]">{{ $meta['label'] }}</span>
                            <span class="font-black text-gray-900 text-sm">{{ $meta['value'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- SECCIÓN 3: BITÁCORA CRONOLÓGICA DE ACTUACIONES --}}
        <div class="mb-6">
            <h2 class="text-xs font-black uppercase tracking-wider text-gray-700 border-b-2 border-gray-800 pb-1.5 mb-3">
                3. Bitácora Cronológica de Actuaciones
            </h2>
            <table class="min-w-full text-xs border border-gray-300">
                <thead>
                    <tr class="bg-gray-100 text-gray-700 uppercase font-bold border-b border-gray-300">
                        <th class="py-2 px-3 text-left w-36">Fecha / Hora</th>
                        <th class="py-2 px-3 text-left w-44">Acción</th>
                        <th class="py-2 px-3 text-left">Detalle / Observación</th>
                        <th class="py-2 px-3 text-left w-40">Funcionario</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @foreach($procedure->logs->sortBy('created_at') as $log)
                        <tr>
                            <td class="py-2 px-3 font-mono whitespace-nowrap">{{ $log->created_at->format('d/m/Y H:i:s') }}</td>
                            <td class="py-2 px-3 font-bold text-gray-800">{{ $log->action_type }}</td>
                            <td class="py-2 px-3 text-gray-700 whitespace-pre-line">{{ $log->description }}</td>
                            <td class="py-2 px-3 text-gray-600">{{ $log->user->name ?? 'Sistema' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- SECCIÓN 4: PROCEDIMIENTOS ANEXOS (SI EXISTEN) --}}
        @if($procedure->children->count() > 0)
            <div class="mb-6">
                <h2 class="text-xs font-black uppercase tracking-wider text-gray-700 border-b pb-1.5 mb-2">
                    4. Llamados / Reportes Anexados ({{ $procedure->children->count() }})
                </h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs">
                    @foreach($procedure->children as $child)
                        <div class="border border-gray-300 rounded p-2 bg-gray-50">
                            <strong>Caso #{{ $child->id }} ({{ $child->created_at->format('H:i') }}):</strong>
                            Informante: {{ $child->caller_name ?: 'Anónimo' }} ({{ $child->caller_phone ?: 'S/T' }})
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- SECCIÓN 5: EVIDENCIA FOTOGRÁFICA --}}
        @if($procedure->evidences->count() > 0)
            <div class="mb-8">
                <h2 class="text-xs font-black uppercase tracking-wider text-gray-700 border-b pb-1.5 mb-3">
                    5. Registro Fotográfico Adjunto ({{ $procedure->evidences->count() }})
                </h2>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-4">
                    @foreach($procedure->evidences as $ev)
                        <div class="border border-gray-300 rounded p-1.5 text-center">
                            <div class="relative overflow-hidden rounded mb-1">
                                <img src="{{ asset('storage/' . $ev->file_path) }}" class="w-full h-40 object-cover">
                                <div x-show="watermark" class="cad-watermark-corner">
                                    BUIN SEGURO · #{{ str_pad($procedure->id, 6, '0', STR_PAD_LEFT) }}
                                </div>
                            </div>
                            <span class="text-[10px] text-gray-500 block">
                                Captura: {{ $ev->created_at->format('d/m/Y H:i') }} · {{ $ev->user->name ?? '' }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- PIE DE FIRMAS --}}
        <div class="mt-14 pt-8 border-t border-gray-300 grid grid-cols-2 gap-12 text-center text-xs text-gray-600">
            <div>
                <div class="border-t border-gray-500 w-56 mx-auto pt-2 font-bold text-gray-800">
                    Firma Operador(a)
                </div>
                <p>{{ $procedure->user->name ?? 'Central BuinSeguro' }}</p>
            </div>
            <div>
                <div class="border-t border-gray-500 w-56 mx-auto pt-2 font-bold text-gray-800">
                    V°B° Supervisor / Jefe de Turno
                </div>
                <p>Dirección de Seguridad Pública</p>
            </div>
        </div>

    </div>

</body>
</html>
