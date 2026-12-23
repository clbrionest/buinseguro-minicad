<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Informe de Respaldo Operativo RRHH ({{ $procedures->count() }}) - BuinSeguro</title>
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
        .rrhh-page-watermark {
            pointer-events: none;
            user-select: none;
            position: absolute;
            inset: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            z-index: 10;
        }
        .rrhh-page-watermark span {
            transform: rotate(-32deg);
            font-size: 32px;
            font-weight: 900;
            letter-spacing: 0.16em;
            text-transform: uppercase;
            color: rgba(29, 31, 89, 0.065);
            text-align: center;
            line-height: 1.35;
            white-space: nowrap;
            border: 3px solid rgba(29, 31, 89, 0.075);
            padding: 12px 26px;
            border-radius: 10px;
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
@php
    $canCustomizeReportDates = auth()->user()?->hasAnyRole(['Administrador', 'Supervisor']) ?? false;
    $defaultEmissionIso = now()->format('Y-m-d\TH:i');
    $defaultEmissionDisplay = now()->format('d/m/Y H:i');
@endphp
<body class="bg-slate-100 text-slate-900 py-6 px-4"
      x-data="{
          rrhhMode: true,
          includeMaskedDetail: true,
          pageWatermark: true,
          watermark: {{ $watermark ? 'true' : 'false' }},
          hideProcedureDates: false,
          emissionDateRaw: '{{ $defaultEmissionIso }}',
          formattedEmissionDate() {
              if (!this.emissionDateRaw || !this.emissionDateRaw.includes('T')) {
                  return '{{ $defaultEmissionDisplay }}';
              }
              const [datePart, timePart] = this.emissionDateRaw.split('T');
              const [y, m, d] = datePart.split('-');
              return `${d}/${m}/${y} ${timePart.slice(0, 5)}`;
          }
      }">

    {{-- BARRA SUPERIOR DE IMPRESIÓN (NO SE IMPRIME) --}}
    <div class="no-print max-w-[816px] mx-auto mb-5 bg-[#1D1F59] text-white p-3.5 rounded-lg shadow space-y-2.5">
        <div class="flex flex-wrap justify-between items-center gap-3">
            <div class="flex items-center gap-3">
                <a href="{{ route('reports.operator') }}" class="text-xs font-semibold text-slate-300 hover:text-white">
                    ← Volver a Mis Gestiones
                </a>
                <span class="text-white/25">|</span>
                <span class="text-xs font-semibold text-[#C5DF81]">Respaldo RRHH (Carta): {{ $procedures->count() }} folio(s)</span>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <label class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-200 cursor-pointer select-none bg-white/10 px-2.5 py-1.5 rounded-md border border-white/15"
                       title="Oculta datos personales delicados (informantes, teléfonos, direcciones exactas y fotografías)">
                    <input type="checkbox" x-model="rrhhMode" class="rounded border-slate-400 text-[#94C11E] focus:ring-[#94C11E]">
                    <span>Modo RRHH</span>
                </label>

                <label x-show="rrhhMode"
                       class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-200 cursor-pointer select-none bg-white/10 px-2.5 py-1.5 rounded-md border border-white/15"
                       title="Muestra el detalle de cada actuación enmascarando automáticamente RUT, PPU/patentes, teléfonos y correos">
                    <input type="checkbox" x-model="includeMaskedDetail" class="rounded border-slate-400 text-[#94C11E] focus:ring-[#94C11E]">
                    <span>Detalle (enmascarado)</span>
                </label>

                <label class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-200 cursor-pointer select-none bg-white/10 px-2.5 py-1.5 rounded-md border border-white/15">
                    <input type="checkbox" x-model="pageWatermark" class="rounded border-slate-400 text-[#94C11E] focus:ring-[#94C11E]">
                    <span>Sello RRHH</span>
                </label>

                <label x-show="!rrhhMode" style="display: none;" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-200 cursor-pointer select-none bg-white/10 px-2.5 py-1.5 rounded-md border border-white/15">
                    <input type="checkbox" x-model="watermark" class="rounded border-slate-400 text-emerald-500 focus:ring-emerald-400">
                    <span>Marca en fotos</span>
                </label>

                <button onclick="window.print()" class="bg-[#94C11E] hover:bg-[#C5DF81] text-[#08080A] font-bold text-xs py-2 px-4 rounded shadow flex items-center gap-1.5 transition">
                    🖨️ Imprimir / PDF (Carta)
                </button>
            </div>
        </div>

        {{-- CONTROLES EXCLUSIVOS PARA ADMINISTRADOR Y SUPERVISOR --}}
        @if($canCustomizeReportDates)
            <div class="pt-2.5 border-t border-white/15 flex flex-wrap items-center justify-between gap-3 text-xs">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-[10px] font-black uppercase tracking-wider text-amber-300">Opciones Supervisión / Admin:</span>
                    <label class="inline-flex items-center gap-1.5 text-slate-200 font-semibold">
                        <span>Fecha de emisión:</span>
                        <input type="datetime-local"
                               x-model="emissionDateRaw"
                               class="rounded border-white/20 bg-white/10 text-white text-xs py-1 px-2 font-mono focus:ring-[#94C11E] focus:border-[#94C11E]">
                    </label>
                </div>

                <label class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-200 cursor-pointer select-none bg-white/10 px-2.5 py-1.5 rounded-md border border-white/15">
                    <input type="checkbox" x-model="hideProcedureDates" class="rounded border-slate-400 text-amber-400 focus:ring-amber-400">
                    <span>Ocultar fechas de procedimientos</span>
                </label>
            </div>
        @endif
    </div>

    {{-- PORTADA / HOJA RESUMEN DEL LOTE --}}
    <div class="print-sheet page-break relative max-w-[816px] mx-auto bg-white shadow-md border border-slate-200 rounded-lg p-7 mb-6 overflow-hidden">
        {{-- Marca de agua distintiva RRHH --}}
        <div x-show="pageWatermark" class="rrhh-page-watermark" aria-hidden="true">
            <span>USO EXCLUSIVO RRHH<br>RESPALDO OPERATIVO · CONFIDENCIAL</span>
        </div>

        <div class="relative z-20">
            {{-- Encabezado Corporativo con Logo --}}
            <div class="flex justify-between items-center border-b-2 border-[#1D1F59] pb-3.5 mb-5 gap-4">
                <div class="flex items-center gap-3.5">
                    <img src="{{ asset('escudo.svg') }}" alt="Escudo Buin Seguro" class="h-12 w-auto object-contain shrink-0">
                    <div>
                        <p class="text-[10px] font-semibold uppercase tracking-[0.16em] text-slate-500">
                            Ilustre Municipalidad de Buin · Dirección de Seguridad Pública
                        </p>
                        <h1 class="text-base font-bold tracking-tight text-[#1D1F59] leading-snug">
                            Buin Seguro — Informe de Respaldo Operativo (RRHH)
                        </h1>
                        <p class="text-[11px] font-medium text-slate-500">
                            Verificador de Gestiones en Central de Despacho (MiniCAD)
                        </p>
                    </div>
                </div>
                <div class="text-right shrink-0">
                    <span class="inline-block bg-[#1D1F59] text-white px-2.5 py-0.5 rounded font-mono font-bold text-[11px] tracking-wider">
                        {{ $procedures->count() }} FOLIO(S)
                    </span>
                    <p x-show="rrhhMode" class="text-[9.5px] font-bold uppercase text-amber-700 mt-1">
                        Datos sensibles reservados
                    </p>
                    <p class="text-[10px] text-slate-500 mt-0.5 font-mono" x-text="formattedEmissionDate()">{{ $defaultEmissionDisplay }}</p>
                </div>
            </div>

            {{-- Datos del Operador Emisor y Parámetros --}}
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-5 bg-slate-50/90 border border-slate-200 rounded-lg p-3.5 text-xs avoid-break">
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
                    <span class="text-[10px] text-slate-500">Casos con intervención registrada</span>
                </div>
                <div>
                    <span class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500">Fecha de Emisión</span>
                    <span class="font-semibold text-slate-800 block mt-0.5 font-mono text-[11px]" x-text="formattedEmissionDate()">{{ $defaultEmissionDisplay }}</span>
                    <span class="text-[10px] text-slate-500">Respaldo administrativo para RRHH</span>
                </div>
            </div>

            <h2 class="text-[11px] font-bold uppercase tracking-wider text-[#1D1F59] border-b border-slate-200 pb-1.5 mb-2.5">
                Resumen de Procedimientos Gestionados
            </h2>
            <table class="min-w-full text-[11px] border border-slate-200 mb-8">
                <thead>
                    <tr class="bg-slate-100 text-slate-700 uppercase font-semibold border-b border-slate-200 text-[10px] tracking-wider">
                        <th class="py-1.5 px-2.5 text-left">Folio</th>
                        <th x-show="!hideProcedureDates" class="py-1.5 px-2.5 text-left">Fecha / Hora</th>
                        <th class="py-1.5 px-2.5 text-left">
                            <span x-show="rrhhMode">Sector</span>
                            <span x-show="!rrhhMode" style="display: none;">Sector / Dirección</span>
                        </th>
                        <th class="py-1.5 px-2.5 text-left">Categoría</th>
                        <th class="py-1.5 px-2.5 text-center">Estado</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @foreach($procedures as $item)
                        <tr class="avoid-break">
                            <td class="py-1.5 px-2.5 font-mono font-bold text-[#1D1F59] whitespace-nowrap">#{{ str_pad($item->id, 6, '0', STR_PAD_LEFT) }}</td>
                            <td x-show="!hideProcedureDates" class="py-1.5 px-2.5 font-mono text-slate-600 whitespace-nowrap">{{ $item->created_at->format('d/m/Y H:i') }}</td>
                            <td class="py-1.5 px-2.5 text-slate-800">
                                <span>{{ $item->sector->name ?? 'N/A' }}</span>
                                <span x-show="!rrhhMode" style="display: none;"> — {{ $item->exact_address }}</span>
                            </td>
                            <td class="py-1.5 px-2.5 font-semibold text-slate-800">{{ $item->procedureType->name ?? 'N/A' }}</td>
                            <td class="py-1.5 px-2.5 text-center font-semibold text-slate-700 whitespace-nowrap">{{ $item->status }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            {{-- NOTA DE CONFIDENCIALIDAD --}}
            <div class="mb-10 p-3 rounded-lg bg-slate-50 border border-slate-200 text-[10px] text-slate-600 leading-relaxed avoid-break">
                <strong class="text-slate-800 uppercase">Nota de Uso Administrativo (RRHH):</strong>
                El presente documento certifica únicamente la gestión operativa efectuada en la plataforma Buin Seguro MiniCAD por el funcionario emisor en el período indicado, sirviendo como verificador de respaldo para fines administrativos y de Recursos Humanos. En cumplimiento de protección de datos personales, los antecedentes sensibles de terceros se mantienen reservados.
            </div>

            {{-- BLOQUE DE FIRMAS: OPERADOR QUE EXPORTA + SUPERVISOR DIRECTO --}}
            <div class="pt-8 mt-6 grid grid-cols-2 gap-12 text-center text-xs text-slate-700 avoid-break">
                <div>
                    <div class="border-t border-slate-500 w-60 mx-auto pt-2">
                        <p class="font-bold text-slate-900">{{ auth()->user()->name }}</p>
                        <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-500 mt-0.5">
                            Firma Operador(a) que Exporta
                        </p>
                        <p class="text-[10px] text-slate-400">
                            {{ auth()->user()->roles->first()?->name ?? 'Operador' }}
                            @if(auth()->user()->extension) · Anexo {{ auth()->user()->extension }} @endif
                        </p>
                    </div>
                </div>
                <div>
                    <div class="border-t border-slate-500 w-60 mx-auto pt-2">
                        <p class="font-bold text-slate-900">V°B° Supervisor(a) Directo</p>
                        <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-500 mt-0.5">
                            Firma y Timbre Supervisión
                        </p>
                        <p class="text-[10px] text-slate-400">
                            Dirección de Seguridad Pública — Buin Seguro
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- FICHAS INDIVIDUALES EN FORMATO CARTA --}}
    @foreach($procedures as $procedure)
        <div class="print-sheet {{ ! $loop->last ? 'page-break mb-6' : '' }} relative max-w-[816px] mx-auto bg-white shadow-md border border-slate-200 rounded-lg p-7 overflow-hidden">
            {{-- Marca de agua distintiva RRHH --}}
            <div x-show="pageWatermark" class="rrhh-page-watermark" aria-hidden="true">
                <span>USO EXCLUSIVO RRHH<br>RESPALDO OPERATIVO · CONFIDENCIAL</span>
            </div>

            <div class="relative z-20">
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
                    <div class="border border-slate-200 rounded-md p-3 bg-slate-50/70 space-y-1">
                        <div class="text-[10px] font-bold uppercase tracking-wider text-[#1D1F59] border-b border-slate-200 pb-1 mb-1.5">
                            Antecedentes del Procedimiento
                        </div>
                        <div><span class="font-semibold text-slate-500">Categoría:</span> <span class="font-bold text-slate-900">{{ $procedure->procedureType->name ?? 'N/A' }}</span></div>
                        <div><span class="font-semibold text-slate-500">Sector:</span> {{ $procedure->sector->name ?? 'N/A' }}</div>
                        <div x-show="!rrhhMode" style="display: none;"><span class="font-semibold text-slate-500">Dirección:</span> {{ $procedure->exact_address }}</div>
                        <div x-show="!hideProcedureDates"><span class="font-semibold text-slate-500">Recepción:</span> <span class="font-mono">{{ $procedure->created_at->format('d/m/Y H:i:s') }}</span></div>
                        <div><span class="font-semibold text-slate-500">Operador:</span> {{ $procedure->user->name ?? 'Sistema' }}</div>
                        @if($procedure->derived_to)
                            <div><span class="font-semibold text-slate-500">Derivado a:</span> <span class="font-bold text-indigo-800">{{ $procedure->derived_to }}</span></div>
                        @endif
                        @if($procedure->closure_resolution)
                            <div><span class="font-semibold text-slate-500">Resolución Cierre:</span> <span class="font-bold text-emerald-800">{{ $procedure->closure_resolution }}</span></div>
                        @endif
                    </div>
                    <div class="border border-slate-200 rounded-md p-3 bg-slate-50/70 space-y-1">
                        <div class="text-[10px] font-bold uppercase tracking-wider text-[#1D1F59] border-b border-slate-200 pb-1 mb-1.5">
                            Respuesta Operativa y Tiempos
                        </div>
                        <div x-show="rrhhMode" class="text-[10px] italic text-slate-500">
                            Datos del informante reservados (Respaldo RRHH)
                        </div>
                        <div x-show="!rrhhMode" style="display: none;"><span class="font-semibold text-slate-500">Informante:</span> {{ $procedure->caller_name ?: 'Anónimo' }}</div>
                        <div x-show="!rrhhMode" style="display: none;"><span class="font-semibold text-slate-500">Teléfono:</span> <span class="font-mono">{{ $procedure->caller_phone ?: 'No registrado' }}</span></div>
                        <div><span class="font-semibold text-slate-500">Móvil Asignado:</span> <span class="font-bold text-slate-900">{{ $procedure->device->name ?? 'Sin asignar' }}</span></div>
                        <div x-show="!hideProcedureDates"><span class="font-semibold text-slate-500">Despacho:</span> {{ $procedure->dispatched_at ? $procedure->dispatched_at->format('H:i:s').' ('.$procedure->dispatch_minutes.' min)' : 'Sin despacho' }}</div>
                        <div x-show="!hideProcedureDates"><span class="font-semibold text-slate-500">Llegada:</span> {{ $procedure->arrived_at ? $procedure->arrived_at->format('H:i:s').' ('.$procedure->arrival_minutes.' min)' : 'Sin registro' }}</div>
                        <div x-show="!hideProcedureDates"><span class="font-semibold text-slate-500">Cierre:</span> <span class="font-mono">{{ $procedure->closed_at ? $procedure->closed_at->format('d/m/Y H:i:s') : 'En curso' }}</span></div>
                    </div>
                </div>

                {{-- Bitácora Cronológica --}}
                <div class="mb-4">
                    <h3 class="text-[10.5px] font-bold uppercase tracking-wider text-[#1D1F59] border-b border-slate-300 pb-1 mb-2">
                        Registro Cronológico de Gestiones ({{ $procedure->logs->count() }})
                    </h3>
                    <table class="min-w-full text-[10.5px] border border-slate-200">
                        <thead>
                            <tr class="bg-slate-100 text-slate-700 uppercase font-semibold border-b border-slate-200 text-[9.5px]">
                                <th x-show="!hideProcedureDates" class="py-1.5 px-2 text-left w-28">Fecha / Hora</th>
                                <th class="py-1.5 px-2 text-left w-36">Tipo de Gestión</th>
                                <th class="py-1.5 px-2 text-left" x-show="!rrhhMode || includeMaskedDetail">Detalle</th>
                                <th class="py-1.5 px-2 text-left w-28">Funcionario</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @foreach($procedure->logs->sortBy('created_at') as $log)
                                <tr class="avoid-break">
                                    <td x-show="!hideProcedureDates" class="py-1 px-2 font-mono text-slate-600 whitespace-nowrap">{{ $log->created_at->format('d/m/Y H:i') }}</td>
                                    <td class="py-1 px-2 font-semibold text-slate-800">{{ $log->action_type }}</td>
                                    <td class="py-1 px-2 text-slate-700 whitespace-pre-line" x-show="!rrhhMode || includeMaskedDetail">
                                        <span x-show="rrhhMode">{{ \App\Models\Procedure::maskSensitiveText($log->description, $procedure->caller_name) }}</span>
                                        <span x-show="!rrhhMode" style="display: none;">{{ $log->description }}</span>
                                    </td>
                                    <td class="py-1 px-2 text-slate-600">{{ $log->user->name ?? 'Sistema' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Evidencias Fotográficas (ocultas en Modo RRHH para proteger privacidad) --}}
                @if($procedure->evidences->count() > 0)
                    <div x-show="!rrhhMode" style="display: none;" class="avoid-break">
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
                                        <span x-show="!hideProcedureDates">{{ $ev->created_at->format('d/m/Y H:i') }} · </span>{{ $ev->user->name ?? '' }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>
    @endforeach
</body>
</html>
