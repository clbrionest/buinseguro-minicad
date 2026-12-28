<div class="py-4 max-w-[1680px] mx-auto px-3 sm:px-6 space-y-4">

    {{-- Cabecera Compacta --}}
    <div class="bg-ui-card border border-ui-border rounded-xl p-4 shadow-xs flex flex-col lg:flex-row justify-between items-start lg:items-center gap-3">
        <div>
            <h1 class="text-xl font-extrabold text-ui-fg flex items-center gap-2.5">
                <span class="w-8 h-8 rounded-lg bg-brand-cobalt text-brand-lime inline-flex items-center justify-center text-sm shadow-xs">
                    <i class="fa-solid fa-earth-americas" aria-hidden="true"></i>
                </span>
                <span>Análisis Territorial</span>
            </h1>
            <div class="flex flex-wrap items-center gap-2 mt-1.5 text-xs">
                <span class="px-2 py-0.5 rounded bg-brand-cobalt/10 text-brand-cobalt dark:bg-brand-cobalt-mid/20 dark:text-brand-cobalt-light font-bold font-mono">
                    {{ $summary['total_points'] }} puntos
                </span>
                <span class="px-2 py-0.5 rounded bg-red-100 text-red-800 font-bold font-mono">
                    {{ $summary['total_hotspots'] }} focos críticos
                </span>
                <span class="px-2 py-0.5 rounded bg-ui-subtle border border-ui-border text-ui-fg font-semibold">
                    Sector: {{ $summary['top_sector'] }}
                </span>
                <span class="px-2 py-0.5 rounded bg-ui-subtle border border-ui-border text-ui-fg font-mono font-semibold">
                    Hora punta: {{ $summary['peak_hour'] }}
                </span>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <div class="inline-flex rounded-lg border border-ui-border bg-ui-subtle p-1 text-xs font-bold">
                @foreach(['7d' => '7 días', '30d' => '30 días', '90d' => '90 días', 'this_month' => 'Este mes'] as $pKey => $pLabel)
                    <button type="button"
                            wire:click="applyDatePreset('{{ $pKey }}')"
                            class="px-2.5 py-1 rounded-md transition {{ $activePreset === $pKey ? 'bg-brand-cobalt text-white dark:bg-brand-cobalt-mid dark:text-brand-black' : 'text-ui-muted hover:text-ui-fg' }}">
                        {{ $pLabel }}
                    </button>
                @endforeach
            </div>

            <a href="{{ route('patrols.preventive') }}"
               class="bg-brand-lime hover:bg-brand-lime-mid text-brand-black font-extrabold text-xs px-3.5 py-2 rounded-lg shadow-xs inline-flex items-center gap-1.5 transition">
                <i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
                <span>Planificar Patrullaje</span>
            </a>
        </div>
    </div>

    {{-- Workspace Geoespacial: Panel Lateral + Mapa + Línea de Tiempo --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">

        {{-- COLUMNA IZQUIERDA (3 cols): FILTROS + FOCOS DETECTADOS --}}
        <div class="lg:col-span-3 space-y-4">
            <div class="bg-ui-card border border-ui-border rounded-xl p-4 shadow-xs space-y-3">
                <div class="flex items-center justify-between border-b border-ui-border pb-2">
                    <h2 class="text-xs font-extrabold uppercase tracking-wider text-ui-fg">Filtros</h2>
                    <button type="button" wire:click="clearFilters" class="text-[11px] font-bold text-brand-cobalt dark:text-brand-cobalt-light hover:underline">
                        Limpiar
                    </button>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-ui-muted mb-0.5">Desde</label>
                        <input type="date" wire:model.live="startDate" class="w-full rounded-lg border-ui-border bg-ui-subtle text-ui-fg text-xs py-1.5">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-ui-muted mb-0.5">Hasta</label>
                        <input type="date" wire:model.live="endDate" class="w-full rounded-lg border-ui-border bg-ui-subtle text-ui-fg text-xs py-1.5">
                    </div>
                </div>

                <div>
                    <label class="block text-[10px] font-bold uppercase text-ui-muted mb-0.5">Sector</label>
                    <select wire:model.live="sector_id" class="w-full rounded-lg border-ui-border bg-ui-subtle text-ui-fg text-xs py-1.5 font-semibold">
                        <option value="">Todos los sectores</option>
                        @foreach($sectors as $s)
                            <option value="{{ $s->id }}">{{ $s->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[10px] font-bold uppercase text-ui-muted mb-0.5">Tipo de Incidente</label>
                    <select wire:model.live="procedure_type_id" class="w-full rounded-lg border-ui-border bg-ui-subtle text-ui-fg text-xs py-1.5 font-semibold">
                        <option value="">Todos los tipos</option>
                        @foreach($procedureTypes as $t)
                            <option value="{{ $t->id }}">{{ $t->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-ui-muted mb-0.5">Franja Horaria</label>
                        <select wire:model.live="timeSlot" class="w-full rounded-lg border-ui-border bg-ui-subtle text-ui-fg text-xs py-1.5 font-semibold">
                            <option value="">Todas</option>
                            <option value="madrugada">00–06h</option>
                            <option value="manana">06–12h</option>
                            <option value="tarde">12–18h</option>
                            <option value="noche">18–24h</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-ui-muted mb-0.5">Días</label>
                        <select wire:model.live="dayGroup" class="w-full rounded-lg border-ui-border bg-ui-subtle text-ui-fg text-xs py-1.5 font-semibold">
                            <option value="">Todos</option>
                            <option value="weekdays">Lun–Vie</option>
                            <option value="weekend">Sáb–Dom</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-ui-muted mb-0.5">Estado</label>
                        <select wire:model.live="status_filter" class="w-full rounded-lg border-ui-border bg-ui-subtle text-ui-fg text-xs py-1.5 font-semibold">
                            <option value="">Todos</option>
                            <option value="Pendiente">Pendiente</option>
                            <option value="En Camino">En Camino</option>
                            <option value="En el Lugar">En el Lugar</option>
                            <option value="Derivado">Derivado</option>
                            <option value="Cerrado">Cerrado</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-ui-muted mb-0.5">Móvil</label>
                        <select wire:model.live="device_id" class="w-full rounded-lg border-ui-border bg-ui-subtle text-ui-fg text-xs py-1.5 font-semibold">
                            <option value="">Todos</option>
                            @foreach($devices as $d)
                                <option value="{{ $d->id }}">{{ $d->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="pt-2 border-t border-ui-border">
                    <label class="inline-flex items-center gap-2 text-xs font-bold text-ui-fg cursor-pointer">
                        <input type="checkbox" wire:model.live="onlyHighRelevance" class="rounded border-ui-border text-amber-600 focus:ring-amber-500">
                        <i class="fa-solid fa-star text-amber-500 text-[11px]" aria-hidden="true"></i>
                        <span>Solo Alta Relevancia</span>
                    </label>
                </div>

                <div class="pt-2 border-t border-ui-border grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-ui-muted mb-0.5">Foco ≥ casos</label>
                        <input type="number" wire:model.live.debounce.400ms="hotspotThreshold" min="2" max="50" class="w-full rounded-lg border-ui-border bg-ui-subtle text-ui-fg text-xs py-1.5 font-mono font-bold">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-ui-muted mb-0.5">Radio (metros)</label>
                        <input type="number" wire:model.live.debounce.400ms="hotspotRadiusMeters" min="50" max="1000" step="25" class="w-full rounded-lg border-ui-border bg-ui-subtle text-ui-fg text-xs py-1.5 font-mono font-bold">
                    </div>
                </div>
            </div>

            {{-- Ranking de Focos Críticos --}}
            <div class="bg-ui-card border border-ui-border rounded-xl p-4 shadow-xs space-y-2.5">
                <h2 class="text-xs font-extrabold uppercase tracking-wider text-ui-fg flex items-center justify-between border-b border-ui-border pb-2">
                    <span>Focos Críticos</span>
                    <span class="font-mono text-red-600">{{ count($hotspots) }}</span>
                </h2>

                @if(count($hotspots) > 0)
                    <div class="space-y-2 max-h-72 overflow-y-auto pr-1">
                        @foreach($hotspots as $hIdx => $hs)
                            <button type="button"
                                    @click="window.dispatchEvent(new CustomEvent('geospatial-fly-to', { detail: { lat: {{ $hs['lat'] }}, lng: {{ $hs['lng'] }} } }))"
                                    class="w-full text-left p-2.5 rounded-lg bg-ui-subtle hover:bg-brand-cobalt/10 border border-ui-border transition space-y-0.5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-extrabold text-ui-fg truncate">{{ $hs['sector'] }}</span>
                                    <span class="px-1.5 py-0.5 rounded bg-red-600 text-white text-[10px] font-mono font-black shrink-0">{{ $hs['count'] }} casos</span>
                                </div>
                                <div class="text-[11px] text-ui-muted truncate">{{ $hs['address'] }}</div>
                                <div class="text-[10px] font-semibold text-brand-cobalt dark:text-brand-cobalt-light truncate">{{ $hs['breakdown'] }}</div>
                            </button>
                        @endforeach
                    </div>
                @else
                    <p class="text-xs text-ui-muted italic">Sin concentraciones sobre el umbral configurado.</p>
                @endif
            </div>
        </div>

        {{-- COLUMNA DERECHA (9 cols): CONTROLES DE CAPAS + MAPA + LÍNEA DE TIEMPO --}}
        <div class="lg:col-span-9 space-y-3"
             wire:ignore
             x-data="geospatialMapController(@js($dataset))"
             x-init="initMap()">

            {{-- Barra de Capas y Dispersión en Tiempo Real --}}
            <div class="bg-ui-card border border-ui-border rounded-xl p-3.5 shadow-xs flex flex-wrap items-center justify-between gap-3 text-xs">
                <div class="flex flex-wrap items-center gap-2">
                    <label class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md border border-ui-border bg-ui-subtle font-bold text-ui-fg cursor-pointer">
                        <input type="checkbox" x-model="showHeatmap" @change="renderLayers()" class="rounded text-brand-cobalt">
                        <span>Calor</span>
                    </label>
                    <label class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md border border-ui-border bg-ui-subtle font-bold text-ui-fg cursor-pointer">
                        <input type="checkbox" x-model="showHexagons" @change="renderLayers()" class="rounded text-brand-cobalt">
                        <span>Hexágonos</span>
                    </label>
                    <label class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md border border-ui-border bg-ui-subtle font-bold text-ui-fg cursor-pointer">
                        <input type="checkbox" x-model="showHotspots" @change="renderHotspotMarkers()" class="rounded text-red-600">
                        <span>Focos</span>
                    </label>
                    <label class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md border border-ui-border bg-ui-subtle font-bold text-ui-fg cursor-pointer">
                        <input type="checkbox" x-model="showPoints" @change="renderLayers()" class="rounded text-emerald-600">
                        <span>Puntos</span>
                    </label>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <label class="inline-flex items-center gap-1.5 text-[11px] font-bold text-ui-muted">
                        <span>Dispersión</span>
                        <input type="range" min="15" max="90" step="5" x-model.number="radiusPixels" @input="renderLayers()" class="w-20 accent-brand-cobalt">
                        <span class="font-mono text-ui-fg w-6" x-text="radiusPixels"></span>
                    </label>

                    <label class="inline-flex items-center gap-1.5 text-[11px] font-bold text-ui-muted">
                        <span>Intensidad</span>
                        <input type="range" min="0.5" max="4" step="0.25" x-model.number="intensity" @input="renderLayers()" class="w-20 accent-brand-cobalt">
                        <span class="font-mono text-ui-fg w-7" x-text="intensity.toFixed(1)"></span>
                    </label>

                    <select x-model="mapType" @change="updateMapType()" class="rounded-lg border-ui-border bg-ui-subtle text-ui-fg text-xs py-1 px-2 font-semibold">
                        <option value="hybrid">Híbrido</option>
                        <option value="satellite">Satélite</option>
                        <option value="roadmap">Calles</option>
                    </select>
                </div>
            </div>

            {{-- Lienzo del Mapa --}}
            <div class="bg-ui-card border border-ui-border rounded-xl overflow-hidden shadow-xs relative">
                <div x-ref="geoCanvas" class="w-full h-[540px]"></div>
            </div>

            {{-- Barra Inferior: Línea de Tiempo (Time-Lapse) --}}
            <div class="bg-ui-card border border-ui-border rounded-xl p-3.5 shadow-xs flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3 text-xs">
                <div class="flex items-center gap-2">
                    <div class="inline-flex rounded-lg border border-ui-border bg-ui-subtle p-0.5 font-bold">
                        <button type="button" @click="setTimelineMode('all')" :class="timelineMode === 'all' ? 'bg-brand-cobalt text-white' : 'text-ui-muted'" class="px-2.5 py-1 rounded-md transition">Todos</button>
                        <button type="button" @click="setTimelineMode('day')" :class="timelineMode === 'day' ? 'bg-brand-cobalt text-white' : 'text-ui-muted'" class="px-2.5 py-1 rounded-md transition">Por Día</button>
                        <button type="button" @click="setTimelineMode('hour')" :class="timelineMode === 'hour' ? 'bg-brand-cobalt text-white' : 'text-ui-muted'" class="px-2.5 py-1 rounded-md transition">Por Hora</button>
                    </div>

                    <button type="button"
                            x-show="timelineMode !== 'all'"
                            @click="togglePlay()"
                            class="w-8 h-8 rounded-lg bg-brand-lime text-brand-black font-black inline-flex items-center justify-center shadow-xs">
                        <i class="fa-solid" :class="playing ? 'fa-pause' : 'fa-play'" aria-hidden="true"></i>
                    </button>
                </div>

                <div class="flex-1 flex items-center gap-3" x-show="timelineMode !== 'all'">
                    <input type="range"
                           min="0"
                           :max="Math.max(0, timelineSteps().length - 1)"
                           x-model.number="timelineIndex"
                           @input="renderLayers()"
                           class="flex-1 accent-brand-cobalt">
                    <span class="px-2.5 py-1 rounded-md bg-ui-subtle border border-ui-border font-mono font-bold text-ui-fg whitespace-nowrap" x-text="currentTimelineLabel()"></span>
                </div>

                <div class="text-[11px] font-mono font-bold text-ui-muted whitespace-nowrap">
                    Visibles: <span class="text-ui-fg" x-text="filteredPoints().length"></span>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://unpkg.com/deck.gl@latest/dist.min.js"></script>
<script>
    function geospatialMapController(initialDataset) {
        return {
            dataset: initialDataset || { points: [], hotspots: [], dates: [] },
            map: null,
            overlay: null,
            infoWindow: null,
            hotspotMarkers: [],

            // Capas y controles
            showHeatmap: true,
            showHexagons: false,
            showHotspots: true,
            showPoints: false,
            radiusPixels: 40,
            intensity: 1.5,
            threshold: 0.05,
            mapType: 'hybrid',

            // Time-lapse
            timelineMode: 'all', // all | day | hour
            timelineIndex: 0,
            playing: false,
            playTimer: null,

            initMap() {
                if (typeof google === 'undefined' || !google.maps || typeof deck === 'undefined') {
                    return;
                }

                this.map = new google.maps.Map(this.$refs.geoCanvas, {
                    zoom: 13,
                    center: { lat: -33.7320, lng: -70.7420 },
                    mapTypeId: this.mapType,
                    streetViewControl: false,
                    mapTypeControl: false,
                });

                this.infoWindow = new google.maps.InfoWindow();
                this.overlay = new deck.GoogleMapsOverlay({ layers: [] });
                this.overlay.setMap(this.map);

                this.renderLayers();
                this.renderHotspotMarkers();

                Livewire.on('update-geospatial-data', (event) => {
                    const nextData = event?.payload || event?.[0]?.payload;
                    if (!nextData) return;
                    this.stopPlay();
                    this.dataset = nextData;
                    this.timelineIndex = 0;
                    this.renderLayers();
                    this.renderHotspotMarkers();
                });

                window.addEventListener('geospatial-fly-to', (e) => {
                    if (!this.map || !e.detail) return;
                    this.map.panTo({ lat: Number(e.detail.lat), lng: Number(e.detail.lng) });
                    this.map.setZoom(16);
                });
            },

            updateMapType() {
                if (this.map) {
                    this.map.setMapTypeId(this.mapType);
                }
            },

            timelineSteps() {
                if (this.timelineMode === 'day') {
                    return this.dataset.dates || [];
                }
                if (this.timelineMode === 'hour') {
                    return Array.from({ length: 24 }, (_, h) => ({
                        iso: h,
                        label: String(h).padStart(2, '0') + ':00 hrs',
                    }));
                }
                return [];
            },

            currentTimelineLabel() {
                const steps = this.timelineSteps();
                if (!steps.length) return 'Sin datos';
                const step = steps[Math.min(this.timelineIndex, steps.length - 1)];
                return step ? step.label : '';
            },

            setTimelineMode(mode) {
                this.stopPlay();
                this.timelineMode = mode;
                this.timelineIndex = 0;
                this.renderLayers();
            },

            togglePlay() {
                if (this.playing) {
                    this.stopPlay();
                    return;
                }
                const steps = this.timelineSteps();
                if (!steps.length) return;
                this.playing = true;
                this.playTimer = setInterval(() => {
                    const total = this.timelineSteps().length;
                    if (!total) {
                        this.stopPlay();
                        return;
                    }
                    this.timelineIndex = (this.timelineIndex + 1) % total;
                    this.renderLayers();
                }, 850);
            },

            stopPlay() {
                this.playing = false;
                if (this.playTimer) {
                    clearInterval(this.playTimer);
                    this.playTimer = null;
                }
            },

            filteredPoints() {
                const pts = this.dataset.points || [];
                if (this.timelineMode === 'all') return pts;

                const steps = this.timelineSteps();
                if (!steps.length) return [];
                const active = steps[Math.min(this.timelineIndex, steps.length - 1)];
                if (!active) return pts;

                if (this.timelineMode === 'day') {
                    return pts.filter((p) => p.date === active.iso);
                }
                if (this.timelineMode === 'hour') {
                    return pts.filter((p) => Number(p.hour) === Number(active.iso));
                }
                return pts;
            },

            renderLayers() {
                if (!this.overlay || typeof deck === 'undefined') return;
                const pts = this.filteredPoints();
                const layers = [];

                if (this.showHeatmap) {
                    layers.push(new deck.HeatmapLayer({
                        id: 'geo-heatmap',
                        data: pts,
                        getPosition: (d) => [d.lng, d.lat],
                        getWeight: () => 1,
                        radiusPixels: Number(this.radiusPixels),
                        intensity: Number(this.intensity),
                        threshold: Number(this.threshold),
                    }));
                }

                if (this.showHexagons && deck.HexagonLayer) {
                    layers.push(new deck.HexagonLayer({
                        id: 'geo-hexagons',
                        data: pts,
                        getPosition: (d) => [d.lng, d.lat],
                        radius: Math.max(80, Number(this.radiusPixels) * 4),
                        elevationScale: 4,
                        extruded: false,
                        opacity: 0.55,
                    }));
                }

                if (this.showPoints && deck.ScatterplotLayer) {
                    layers.push(new deck.ScatterplotLayer({
                        id: 'geo-points',
                        data: pts,
                        getPosition: (d) => [d.lng, d.lat],
                        getFillColor: () => [148, 193, 30, 220],
                        getLineColor: () => [29, 31, 89, 255],
                        lineWidthMinPixels: 1.5,
                        stroked: true,
                        radiusMinPixels: 5,
                        radiusMaxPixels: 10,
                    }));
                }

                this.overlay.setProps({ layers });
            },

            renderHotspotMarkers() {
                this.hotspotMarkers.forEach((m) => m.setMap(null));
                this.hotspotMarkers = [];

                if (!this.map || !this.showHotspots) return;

                (this.dataset.hotspots || []).forEach((hs) => {
                    const marker = new google.maps.Marker({
                        position: { lat: Number(hs.lat), lng: Number(hs.lng) },
                        map: this.map,
                        label: {
                            text: String(hs.count),
                            color: '#FFFFFF',
                            fontWeight: 'bold',
                            fontSize: '11px',
                        },
                        icon: {
                            path: google.maps.SymbolPath.CIRCLE,
                            scale: Math.min(20, 11 + Math.floor(hs.count / 2)),
                            fillColor: '#DC2626',
                            fillOpacity: 0.92,
                            strokeColor: '#FFFFFF',
                            strokeWeight: 2,
                        },
                        title: `${hs.sector} (${hs.count} casos)`,
                    });

                    marker.addListener('click', () => {
                        this.infoWindow.setContent(`
                            <div style="font-family: 'Encode Sans', sans-serif; max-width: 240px; color: #0f172a;">
                                <div style="font-size: 11px; font-weight: 800; color: #dc2626; text-transform: uppercase;">Foco Crítico · ${hs.count} casos</div>
                                <div style="font-size: 13px; font-weight: 800; margin-top: 2px;">${hs.sector}</div>
                                <div style="font-size: 11px; color: #475569; margin-top: 2px;">${hs.address}</div>
                                <div style="font-size: 11px; font-weight: 700; color: #2c2e83; margin-top: 6px; padding-top: 6px; border-top: 1px solid #e2e8f0;">${hs.breakdown}</div>
                            </div>
                        `);
                        this.infoWindow.open(this.map, marker);
                    });

                    this.hotspotMarkers.push(marker);
                });
            },
        };
    }
</script>
