<div class="py-6 max-w-[1600px] mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

    {{-- Encabezado y Atajos Rápidos --}}
    <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-3">
        <div>
            <h1 class="text-2xl font-extrabold text-ui-fg flex items-center gap-2.5">
                <span class="w-8 h-8 rounded-lg bg-brand-cobalt text-brand-lime inline-flex items-center justify-center text-sm shadow-xs">
                    <i class="fa-solid fa-chart-column" aria-hidden="true"></i>
                </span>
                <span>Estadísticas y Reportes</span>
            </h1>
            <p class="text-xs text-ui-muted mt-1 font-mono cad-tabular">
                {{ $startDate ? \Carbon\Carbon::parse($startDate)->format('d/m/Y') : 'Inicio' }} — {{ $endDate ? \Carbon\Carbon::parse($endDate)->format('d/m/Y') : 'Hoy' }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            {{-- Atajos de Período --}}
            <div class="inline-flex rounded-lg border border-ui-border bg-ui-card p-1 text-xs font-bold shadow-xs">
                @foreach(['today' => 'Hoy', '7d' => '7 días', '30d' => '30 días', 'this_month' => 'Este mes', 'last_month' => 'Mes anterior'] as $presetKey => $presetLabel)
                    <button type="button"
                            wire:click="applyDatePreset('{{ $presetKey }}')"
                            class="px-2.5 py-1 rounded-md transition {{ $activePreset === $presetKey ? 'bg-brand-cobalt text-white dark:bg-brand-cobalt-mid dark:text-brand-black' : 'text-ui-muted hover:text-ui-fg hover:bg-ui-subtle' }}">
                        {{ $presetLabel }}
                    </button>
                @endforeach
            </div>

            @unless($isBasicMode)
                <a href="{{ $this->executivePdfUrl }}"
                   target="_blank"
                   class="bg-brand-lime hover:bg-brand-lime-mid text-brand-black text-xs font-extrabold py-2 px-3.5 rounded-lg shadow-xs inline-flex items-center gap-1.5 transition">
                    <i class="fa-solid fa-file-pdf" aria-hidden="true"></i>
                    <span>Resumen PDF</span>
                </a>

                <button type="button"
                        wire:click="exportToExcel"
                        class="bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold py-2 px-3.5 rounded-lg shadow-xs inline-flex items-center gap-1.5 transition">
                    <i class="fa-solid fa-file-excel" aria-hidden="true"></i>
                    <span>Exportar Excel</span>
                </button>
            @endunless
        </div>
    </div>

    {{-- Filtros --}}
    <div class="bg-white rounded-xl shadow-xs border border-slate-200 p-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 lg:grid-cols-7 gap-3 items-end">
            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Desde</label>
                <input type="date" wire:model.live="startDate" class="w-full rounded-lg border-slate-300 shadow-xs text-xs">
            </div>
            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Hasta</label>
                <input type="date" wire:model.live="endDate" class="w-full rounded-lg border-slate-300 shadow-xs text-xs">
            </div>
            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Sector</label>
                <x-searchable-select
                    wire:model.live="sector_id"
                    :options="$sectors"
                    placeholder="Todos"
                    searchPlaceholder="Buscar sector..."
                />
            </div>
            @unless($isBasicMode)
                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Operador</label>
                    <x-searchable-select
                        wire:model.live="user_id"
                        :options="$operators"
                        placeholder="Todos"
                        searchPlaceholder="Buscar operador..."
                    />
                </div>
            @endunless
            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Tipo</label>
                <x-searchable-select
                    wire:model.live="procedure_type_id"
                    :options="$procedureTypes"
                    placeholder="Todos"
                    searchPlaceholder="Buscar tipo..."
                />
            </div>
            <div>
                <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Móvil</label>
                <x-searchable-select
                    wire:model.live="device_id"
                    :options="$devices"
                    placeholder="Todos"
                    searchPlaceholder="Buscar móvil..."
                />
            </div>
            <div class="flex gap-1.5 items-end">
                <div class="flex-1">
                    <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Estado</label>
                    <select wire:model.live="status_filter" class="w-full rounded-lg border-slate-300 shadow-xs text-xs font-semibold">
                        <option value="">Todos</option>
                        <option value="Pendiente">Pendiente</option>
                        <option value="En Camino">En Camino</option>
                        <option value="En el Lugar">En el Lugar</option>
                        <option value="Derivado">Derivado</option>
                        <option value="Cerrado">Cerrado</option>
                    </select>
                </div>
                @if($sector_id || $procedure_type_id || $device_id || $status_filter || $user_id || $onlyHighRelevance)
                    <button type="button"
                            wire:click="clearFilters"
                            title="Limpiar filtros"
                            class="px-2.5 py-2 rounded-lg border border-slate-300 bg-slate-50 hover:bg-slate-100 text-slate-600 text-xs font-bold transition">
                        <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                    </button>
                @endif
            </div>
        </div>
        <div class="mt-2.5 pt-2.5 border-t border-slate-100 flex items-center justify-between">
            <label class="inline-flex items-center gap-2 text-xs font-bold text-slate-700 cursor-pointer">
                <input type="checkbox" wire:model.live="onlyHighRelevance" class="rounded border-slate-300 text-amber-600 focus:ring-amber-500">
                <i class="fa-solid fa-star text-amber-500 text-[11px]" aria-hidden="true"></i>
                <span>Solo procedimientos de Alta Relevancia</span>
            </label>
        </div>
    </div>

    {{-- KPIs Principales --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
        @php
            $deltaLabel = ! is_null($casesDeltaPercent)
                ? ($casesDeltaPercent >= 0 ? "+{$casesDeltaPercent}%" : "{$casesDeltaPercent}%").' vs período anterior'
                : 'Período consultado';
            $arrivalTone = is_null($avgArrivalSla) ? 'neutral' : ($avgArrivalSla <= 12 ? 'completed' : ($avgArrivalSla <= 20 ? 'warning' : 'critical'));
        @endphp
        <x-cad.kpi-card label="Procedimientos" :value="$totalCases" tone="cobalt" icon="fa-solid fa-folder-open" :period="$deltaLabel" />
        <x-cad.kpi-card label="Cerrados" :value="$closedCases" tone="completed" icon="fa-solid fa-circle-check" period="Finalizados" />
        <x-cad.kpi-card label="Tasa de Cierre" :value="$totalCases > 0 ? round(($closedCases / $totalCases) * 100) : 0" unit="%" tone="lime" icon="fa-solid fa-percent" period="Efectividad" />
        <x-cad.kpi-card label="SLA Despacho" :value="!is_null($avgDispatchSla) ? $avgDispatchSla : 'S/D'" :unit="!is_null($avgDispatchSla) ? 'min' : null" tone="progress" icon="fa-solid fa-stopwatch" period="Promedio" />
        <x-cad.kpi-card label="SLA Arribo" :value="!is_null($avgArrivalSla) ? $avgArrivalSla : 'S/D'" :unit="!is_null($avgArrivalSla) ? 'min' : null" :tone="$arrivalTone" icon="fa-solid fa-gauge-high" period="Promedio" />
    </div>

    {{-- Resumen Telefonía del Período --}}
    <div class="bg-white rounded-xl border border-slate-200 shadow-xs p-4 flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4">
        <div class="flex flex-wrap items-center gap-4">
            <div class="flex items-center gap-2 text-xs font-black uppercase text-slate-700">
                <i class="fa-solid fa-phone-volume text-brand-cobalt dark:text-brand-cobalt-mid" aria-hidden="true"></i>
                <span>Telefonía</span>
            </div>
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <span class="px-2.5 py-1 rounded-md bg-slate-100 text-slate-800 font-bold cad-tabular">Total: {{ $totalCalls }}</span>
                <span class="px-2.5 py-1 rounded-md bg-indigo-100 text-indigo-800 font-bold cad-tabular">Con caso: {{ $linkedCalls }} ({{ $callConversionRate }}%)</span>
                <span class="px-2.5 py-1 rounded-md bg-amber-100 text-amber-800 font-bold cad-tabular">Tipificados: {{ $classifiedCalls }}</span>
                @if($unattendedCalls > 0)
                    <span class="px-2.5 py-1 rounded-md bg-red-100 text-red-800 font-bold cad-tabular">Sin atender: {{ $unattendedCalls }}</span>
                @endif
            </div>
        </div>

        @if($callClassificationsBreakdown->count() > 0)
            <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                @foreach($callClassificationsBreakdown as $cb)
                    <span class="px-2 py-0.5 rounded bg-slate-50 border border-slate-200 text-slate-700 font-semibold">
                        {{ $cb->classification }}: <strong>{{ $cb->total }}</strong>
                    </span>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Gráficos Reactivos + Heatmap --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6" wire:ignore>
        <div class="bg-white rounded-xl shadow-xs border border-slate-200 p-5">
            <h3 class="text-sm font-bold text-slate-800 mb-3">Procedimientos por Sector</h3>
            <div class="relative h-64 w-full flex justify-center">
                <canvas id="sectorChart"></canvas>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-xs border border-slate-200 p-5">
            <h3 class="text-sm font-bold text-slate-800 mb-3">Tendencia Diaria</h3>
            <div class="relative h-64 w-full">
                <canvas id="dailyChart"></canvas>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-xs border border-slate-200 p-5">
            <h3 class="text-sm font-bold text-slate-800 mb-3">Top Tipos de Incidente</h3>
            <div class="relative h-64 w-full">
                <canvas id="typeChart"></canvas>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-xs border border-slate-200 p-5">
            <h3 class="text-sm font-bold text-slate-800 mb-3">Distribución Horaria</h3>
            <div class="relative h-64 w-full">
                <canvas id="hourlyChart"></canvas>
            </div>
        </div>

        @unless($isBasicMode)
            <div class="bg-white rounded-xl shadow-xs border border-slate-200 p-5 lg:col-span-2">
                <h3 class="text-sm font-bold text-slate-800 mb-3">Mapa de Calor Territorial</h3>
                <div id="heatmap-canvas" class="w-full h-72 rounded-lg border border-slate-200"></div>
            </div>
        @endunless
    </div>

    @unless($isBasicMode)
    {{-- Derivaciones, Resoluciones y Rankings --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Derivaciones y Resoluciones --}}
        <div class="bg-white rounded-xl shadow-xs border border-slate-200 p-5 space-y-5">
            <div>
                <h3 class="text-sm font-bold text-slate-800 border-b border-slate-200 pb-2 mb-3">Derivaciones Externas</h3>
                @if(count($derivationsTop) > 0)
                    <div class="space-y-2 text-xs">
                        @foreach($derivationsTop as $agency => $count)
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-semibold text-slate-700 truncate">{{ $agency }}</span>
                                <span class="px-2 py-0.5 rounded bg-indigo-100 text-indigo-800 font-black font-mono">{{ $count }}</span>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-xs text-slate-400 italic">Sin derivaciones registradas en este período.</p>
                @endif
            </div>

            <div>
                <h3 class="text-sm font-bold text-slate-800 border-b border-slate-200 pb-2 mb-3">Resoluciones de Cierre</h3>
                @if(count($resolutionsTop) > 0)
                    <div class="space-y-2 text-xs">
                        @foreach($resolutionsTop as $resName => $count)
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-semibold text-slate-700 truncate">{{ $resName }}</span>
                                <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 font-black font-mono">{{ $count }}</span>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-xs text-slate-400 italic">Sin resoluciones de cierre registradas en este período.</p>
                @endif
            </div>
        </div>

        {{-- Rankings por Operador y Móvil --}}
        <div class="bg-white rounded-xl shadow-xs border border-slate-200 p-5 space-y-5">
            <div>
                <h3 class="text-sm font-bold text-slate-800 border-b border-slate-200 pb-2 mb-3">Gestión por Operador</h3>
                @if($operatorStats->count() > 0)
                    <table class="min-w-full text-xs">
                        <thead>
                            <tr class="text-slate-500 uppercase text-[10px] border-b border-slate-200">
                                <th class="py-1.5 text-left">Operador</th>
                                <th class="py-1.5 text-center">Casos</th>
                                <th class="py-1.5 text-center">Cerrados</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($operatorStats as $op)
                                <tr>
                                    <td class="py-1.5 font-semibold text-slate-800">{{ $op->operator_name }}</td>
                                    <td class="py-1.5 text-center font-mono font-bold text-slate-900">{{ $op->total }}</td>
                                    <td class="py-1.5 text-center font-mono font-bold text-emerald-700">{{ $op->closed_total }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @else
                    <p class="text-xs text-slate-400 italic">Sin registros para mostrar.</p>
                @endif
            </div>

            <div>
                <h3 class="text-sm font-bold text-slate-800 border-b border-slate-200 pb-2 mb-3">Desempeño por Móvil</h3>
                @if($deviceStats->count() > 0)
                    <table class="min-w-full text-xs">
                        <thead>
                            <tr class="text-slate-500 uppercase text-[10px] border-b border-slate-200">
                                <th class="py-1.5 text-left">Móvil</th>
                                <th class="py-1.5 text-center">Casos</th>
                                <th class="py-1.5 text-center">Arribo Prom.</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($deviceStats as $dev)
                                <tr>
                                    <td class="py-1.5 font-semibold text-slate-800">{{ $dev->device_name }}</td>
                                    <td class="py-1.5 text-center font-mono font-bold text-slate-900">{{ $dev->total }}</td>
                                    <td class="py-1.5 text-center font-mono font-semibold text-slate-700">
                                        {{ ! is_null($dev->avg_arrival_min) ? $dev->avg_arrival_min.' min' : 'S/D' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @else
                    <p class="text-xs text-slate-400 italic">Sin asignaciones a móviles en este período.</p>
                @endif
            </div>
        </div>
    </div>

    {{-- Tabla Detallada de Procedimientos --}}
    <div class="bg-white shadow-xs rounded-xl border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full leading-normal text-xs">
                <thead>
                    <tr class="bg-slate-900 text-white uppercase tracking-wider">
                        <th class="py-3 px-4 text-left">Folio / Fecha</th>
                        <th class="py-3 px-4 text-left">Sector / Dirección</th>
                        <th class="py-3 px-4 text-left">Tipo / Móvil</th>
                        <th class="py-3 px-4 text-left">Operador</th>
                        <th class="py-3 px-4 text-center">Estado</th>
                        <th class="py-3 px-4 text-center">SLA</th>
                        <th class="py-3 px-4 text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($procedures as $procedure)
                        <tr wire:key="rep-proc-{{ $procedure->id }}" class="hover:bg-slate-50/80 transition">
                            <td class="py-3 px-4 whitespace-nowrap font-mono">
                                <div class="font-bold text-slate-900">#{{ $procedure->id }}</div>
                                <div class="text-[11px] text-slate-500">{{ $procedure->created_at->format('d/m/Y H:i') }}</div>
                            </td>
                            <td class="py-3 px-4">
                                <div class="font-bold text-slate-900">{{ $procedure->sector->name ?? 'N/A' }}</div>
                                <div class="text-[11px] text-slate-500">{{ $procedure->exact_address }}</div>
                            </td>
                            <td class="py-3 px-4">
                                <div class="font-semibold text-slate-800">{{ $procedure->procedureType->name ?? 'N/A' }}</div>
                                @if($procedure->device)
                                    <div class="text-[11px] text-slate-500">🚓 {{ $procedure->device->name }}</div>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-slate-700 font-medium whitespace-nowrap">
                                {{ $procedure->user->name ?? 'Sistema' }}
                            </td>
                            <td class="py-3 px-4 text-center whitespace-nowrap">
                                <x-cad.procedure-status :status="$procedure->status" />
                            </td>
                            <td class="py-3 px-4 text-center whitespace-nowrap">
                                @php $sla = $procedure->sla_traffic_light; @endphp
                                <span class="inline-flex items-center gap-1.5 border py-0.5 px-2 rounded-full text-[11px] font-bold {{ $sla['badge'] }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $sla['dot'] }}"></span>
                                    {{ $sla['label'] }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-center whitespace-nowrap">
                                <div class="inline-flex items-center gap-2">
                                    <a href="{{ route('procedures.show', $procedure->id) }}" target="_blank" class="text-blue-600 hover:underline font-bold">Ver</a>
                                    <a href="{{ route('procedures.print', $procedure->id) }}" target="_blank" class="bg-slate-100 hover:bg-slate-200 text-slate-800 border border-slate-200 px-2 py-0.5 rounded font-bold">PDF</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 px-6 text-center text-slate-400 font-semibold">
                                No se encontraron procedimientos para estos filtros.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4 border-t border-slate-200 bg-slate-50">
            {{ $procedures->links() }}
        </div>
    </div>
    @endunless
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://unpkg.com/deck.gl@latest/dist.min.js"></script>

<script>
    document.addEventListener('livewire:initialized', () => {
        const isDarkTheme = () => document.documentElement.getAttribute('data-theme') === 'dark';
        const chartTextColor = () => isDarkTheme() ? '#CBD5E1' : '#475569';
        const chartGridColor = () => isDarkTheme() ? 'rgba(148, 163, 184, 0.14)' : 'rgba(148, 163, 184, 0.22)';

        const baseScaleOptions = () => ({
            x: { ticks: { color: chartTextColor(), font: { size: 11 } }, grid: { color: chartGridColor() } },
            y: { ticks: { color: chartTextColor(), font: { size: 11 } }, grid: { color: chartGridColor() }, beginAtZero: true },
        });

        // 1. Sector (Doughnut)
        const sectorChart = new Chart(document.getElementById('sectorChart').getContext('2d'), {
            type: 'doughnut',
            data: {
                labels: {!! $chartLabels !!},
                datasets: [{
                    label: 'Procedimientos',
                    data: {!! $chartValues !!},
                    backgroundColor: ['#2C2E83', '#94C11E', '#3B82F6', '#F59E0B', '#EF4444', '#8B5CF6', '#10B981', '#EC4899'],
                    borderWidth: 1,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'right', labels: { color: chartTextColor(), boxWidth: 12, font: { size: 11 } } } },
            },
        });

        // 2. Tendencia Diaria (Bar/Line)
        const dailyChart = new Chart(document.getElementById('dailyChart').getContext('2d'), {
            type: 'bar',
            data: {
                labels: {!! $dailyLabelsJson !!},
                datasets: [{
                    label: 'Casos por día',
                    data: {!! $dailyValuesJson !!},
                    backgroundColor: '#2C2E83',
                    borderRadius: 4,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: baseScaleOptions(),
            },
        });

        // 3. Top Tipos
        const typeChart = new Chart(document.getElementById('typeChart').getContext('2d'), {
            type: 'bar',
            data: {
                labels: {!! $typeLabels !!},
                datasets: [{
                    label: 'Casos',
                    data: {!! $typeValues !!},
                    backgroundColor: '#4F46E5',
                    borderRadius: 4,
                }],
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: baseScaleOptions(),
            },
        });

        // 4. Distribución Horaria
        const hourlyChart = new Chart(document.getElementById('hourlyChart').getContext('2d'), {
            type: 'line',
            data: {
                labels: {!! $hourlyLabels !!},
                datasets: [{
                    label: 'Casos por hora',
                    data: {!! $hourlyValues !!},
                    borderColor: '#0284C7',
                    backgroundColor: 'rgba(2, 132, 199, 0.15)',
                    fill: true,
                    tension: 0.3,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: baseScaleOptions(),
            },
        });

        // Actualizar colores si el usuario cambia Claro/Oscuro en vivo
        const themeObserver = new MutationObserver(() => {
            const txt = chartTextColor();
            const grd = chartGridColor();
            sectorChart.options.plugins.legend.labels.color = txt;
            [dailyChart, typeChart, hourlyChart].forEach((ch) => {
                ch.options.scales.x.ticks.color = txt;
                ch.options.scales.y.ticks.color = txt;
                ch.options.scales.x.grid.color = grd;
                ch.options.scales.y.grid.color = grd;
            });
            [sectorChart, dailyChart, typeChart, hourlyChart].forEach((ch) => ch.update('none'));
        });
        themeObserver.observe(document.documentElement, { attributes: true, attributeFilter: ['data-theme'] });

        // Escuchar actualizaciones reactivas de gráficos desde Livewire
        Livewire.on('update-charts', (event) => {
            const payload = event?.charts || event?.[0]?.charts;
            if (!payload) return;

            if (payload.sector) {
                sectorChart.data.labels = payload.sector.labels;
                sectorChart.data.datasets[0].data = payload.sector.values;
                sectorChart.update();
            }
            if (payload.daily) {
                dailyChart.data.labels = payload.daily.labels;
                dailyChart.data.datasets[0].data = payload.daily.values;
                dailyChart.update();
            }
            if (payload.types) {
                typeChart.data.labels = payload.types.labels;
                typeChart.data.datasets[0].data = payload.types.values;
                typeChart.update();
            }
            if (payload.hourly) {
                hourlyChart.data.labels = payload.hourly.labels;
                hourlyChart.data.datasets[0].data = payload.hourly.values;
                hourlyChart.update();
            }
        });

        // Mapa de Calor (Deck.gl)
        let overlay = null;
        if (typeof google !== 'undefined' && google.maps && typeof deck !== 'undefined') {
            const map = new google.maps.Map(document.getElementById('heatmap-canvas'), {
                zoom: 13,
                center: { lat: -33.7320, lng: -70.7420 },
                mapTypeId: 'satellite',
            });
            overlay = new deck.GoogleMapsOverlay({ layers: [] });
            overlay.setMap(map);
            @this.updateMap();
        }

        Livewire.on('update-heatmap', (event) => {
            if (!overlay) return;
            const locations = event[0]?.data || event?.data || event;
            if (locations && Array.isArray(locations)) {
                overlay.setProps({
                    layers: [
                        new deck.HeatmapLayer({
                            id: 'heatmapLayer',
                            data: locations,
                            getPosition: d => [d.lng, d.lat],
                            getWeight: () => 1,
                            radiusPixels: 35,
                            intensity: 1.5,
                            threshold: 0.05,
                        }),
                    ],
                });
            }
        });
    });
</script>
