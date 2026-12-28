<div class="py-6 max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-5">

    {{-- Cabecera --}}
    <div class="bg-ui-card border border-ui-border rounded-2xl p-5 shadow-xs flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-extrabold text-ui-fg tracking-tight flex items-center gap-2.5">
                <span class="w-8 h-8 rounded-lg bg-brand-cobalt text-brand-lime inline-flex items-center justify-center text-sm shadow-xs">
                    <i class="fa-solid fa-folder-open" aria-hidden="true"></i>
                </span>
                <span>Explorador e Historial de Procedimientos</span>
            </h1>
            <div class="flex flex-wrap items-center gap-2 mt-2 text-xs">
                <span class="px-2 py-0.5 rounded bg-ui-subtle border border-ui-border text-ui-fg font-mono font-bold">
                    {{ $totalCount }} totales
                </span>
                <span class="px-2 py-0.5 rounded bg-indigo-100 text-indigo-800 border border-indigo-200 font-mono font-bold">
                    {{ $nonPhoneCount }} otros medios
                </span>
                <span class="px-2 py-0.5 rounded bg-blue-100 text-blue-800 border border-blue-200 font-mono font-bold">
                    {{ $phoneCount }} telefónicos
                </span>
                <span class="px-2 py-0.5 rounded bg-amber-100 text-amber-900 border border-amber-300 font-mono font-bold">
                    ★ {{ $highRelevanceCount }} alta relevancia
                </span>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            {{-- Selector rápido de Medio de Ingreso --}}
            <div class="inline-flex rounded-lg border border-ui-border bg-ui-subtle p-1 text-xs font-bold">
                <button type="button"
                        wire:click="$set('channelScope', '')"
                        class="px-3 py-1.5 rounded-md transition {{ $channelScope === '' ? 'bg-brand-cobalt text-white dark:bg-brand-cobalt-mid dark:text-brand-black' : 'text-ui-muted hover:text-ui-fg' }}">
                    Todos
                </button>
                <button type="button"
                        wire:click="$set('channelScope', 'non_phone')"
                        class="px-3 py-1.5 rounded-md transition {{ $channelScope === 'non_phone' ? 'bg-indigo-600 text-white' : 'text-ui-muted hover:text-ui-fg' }}">
                    Otros Medios
                </button>
                <button type="button"
                        wire:click="$set('channelScope', 'phone')"
                        class="px-3 py-1.5 rounded-md transition {{ $channelScope === 'phone' ? 'bg-blue-600 text-white' : 'text-ui-muted hover:text-ui-fg' }}">
                    Telefónicos
                </button>
            </div>

            @if($canExport)
                <a href="{{ $this->filteredPrintUrl }}"
                   target="_blank"
                   class="bg-brand-lime hover:bg-brand-lime-mid text-brand-black text-xs font-extrabold py-2 px-3 rounded-lg shadow-xs inline-flex items-center gap-1.5 transition">
                    <i class="fa-solid fa-file-pdf" aria-hidden="true"></i>
                    <span>Informe PDF</span>
                </a>
                <button type="button"
                        wire:click="exportToExcel"
                        class="bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold py-2 px-3 rounded-lg shadow-xs inline-flex items-center gap-1.5 transition">
                    <i class="fa-solid fa-file-excel" aria-hidden="true"></i>
                    <span>Excel</span>
                </button>
            @endif
        </div>
    </div>

    {{-- Buscador Profundo + Barra de Filtros estilo Excel --}}
    <div class="bg-ui-card border border-ui-border rounded-xl p-4 shadow-xs space-y-3">
        <div class="relative">
            <i class="fa-solid fa-magnifying-glass absolute left-3 top-3 text-ui-muted text-xs" aria-hidden="true"></i>
            <input type="text"
                   wire:model.live.debounce.300ms="search"
                   placeholder="Búsqueda profunda: patente (ej: ABCD12), RUT, nombre, teléfono, dirección, texto en bitácora o metadatos..."
                   class="w-full text-xs rounded-lg border-ui-border bg-ui-subtle text-ui-fg pl-9 pr-3 py-2.5 font-medium focus:ring-brand-cobalt">
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-9 gap-2.5">
            <div>
                <label class="block text-[10px] font-bold uppercase text-ui-muted mb-1">Desde</label>
                <input type="date" wire:model.live="startDate" class="w-full rounded-lg border-ui-border bg-ui-subtle text-ui-fg text-xs py-1.5">
            </div>
            <div>
                <label class="block text-[10px] font-bold uppercase text-ui-muted mb-1">Hasta</label>
                <input type="date" wire:model.live="endDate" class="w-full rounded-lg border-ui-border bg-ui-subtle text-ui-fg text-xs py-1.5">
            </div>
            <div>
                <label class="block text-[10px] font-bold uppercase text-ui-muted mb-1">Origen</label>
                <select wire:model.live="origin_id" class="w-full rounded-lg border-ui-border bg-ui-subtle text-ui-fg text-xs py-1.5 font-semibold">
                    <option value="">Todos</option>
                    @foreach($origins as $o)
                        <option value="{{ $o->id }}">{{ $o->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[10px] font-bold uppercase text-ui-muted mb-1">Sector</label>
                <select wire:model.live="sector_id" class="w-full rounded-lg border-ui-border bg-ui-subtle text-ui-fg text-xs py-1.5 font-semibold">
                    <option value="">Todos</option>
                    @foreach($sectors as $s)
                        <option value="{{ $s->id }}">{{ $s->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[10px] font-bold uppercase text-ui-muted mb-1">Tipo</label>
                <select wire:model.live="procedure_type_id" class="w-full rounded-lg border-ui-border bg-ui-subtle text-ui-fg text-xs py-1.5 font-semibold">
                    <option value="">Todos</option>
                    @foreach($procedureTypes as $t)
                        <option value="{{ $t->id }}">{{ $t->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[10px] font-bold uppercase text-ui-muted mb-1">Estado</label>
                <select wire:model.live="status_filter" class="w-full rounded-lg border-ui-border bg-ui-subtle text-ui-fg text-xs py-1.5 font-semibold">
                    <option value="">Todos</option>
                    <option value="Pendiente">Pendiente</option>
                    <option value="En Camino">En Camino</option>
                    <option value="En el Lugar">En el Lugar</option>
                    <option value="Derivado">Derivado</option>
                    <option value="Cerrado">Cerrado</option>
                    <option value="Cancelado">Cancelado</option>
                </select>
            </div>
            <div>
                <label class="block text-[10px] font-bold uppercase text-ui-muted mb-1">Móvil</label>
                <select wire:model.live="device_id" class="w-full rounded-lg border-ui-border bg-ui-subtle text-ui-fg text-xs py-1.5 font-semibold">
                    <option value="">Todos</option>
                    @foreach($devices as $d)
                        <option value="{{ $d->id }}">{{ $d->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[10px] font-bold uppercase text-ui-muted mb-1">Derivación</label>
                <select wire:model.live="derivedTo" class="w-full rounded-lg border-ui-border bg-ui-subtle text-ui-fg text-xs py-1.5 font-semibold">
                    <option value="">Todas</option>
                    @foreach($resolutionOptions as $opt)
                        <option value="{{ $opt }}">{{ $opt }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[10px] font-bold uppercase text-ui-muted mb-1">Resolución</label>
                <select wire:model.live="closureResolution" class="w-full rounded-lg border-ui-border bg-ui-subtle text-ui-fg text-xs py-1.5 font-semibold">
                    <option value="">Todas</option>
                    @foreach($resolutionOptions as $opt)
                        <option value="{{ $opt }}">{{ $opt }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="pt-2 border-t border-ui-border flex flex-wrap items-center justify-between gap-2">
            <label class="inline-flex items-center gap-2 text-xs font-bold text-ui-fg cursor-pointer">
                <input type="checkbox" wire:model.live="onlyHighRelevance" class="rounded border-ui-border text-amber-600 focus:ring-amber-500">
                <i class="fa-solid fa-star text-amber-500 text-[11px]" aria-hidden="true"></i>
                <span>Solo Alta Relevancia</span>
            </label>

            <button type="button"
                    wire:click="clearFilters"
                    class="text-xs font-bold text-brand-cobalt dark:text-brand-cobalt-light hover:underline">
                Limpiar filtros
            </button>
        </div>
    </div>

    {{-- Tabla de Procedimientos --}}
    <div class="bg-ui-card border border-ui-border rounded-2xl shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full leading-normal">
                <thead>
                    <tr class="bg-ui-sidebar text-white text-[11px] uppercase tracking-wider">
                        <th class="py-3 px-4 text-left font-black">Folio / Fecha</th>
                        <th class="py-3 px-4 text-left font-black">Origen</th>
                        <th class="py-3 px-4 text-left font-black">Sector y Dirección</th>
                        <th class="py-3 px-4 text-left font-black">Tipo</th>
                        <th class="py-3 px-4 text-left font-black">Móvil / Operador</th>
                        <th class="py-3 px-4 text-center font-black">Estado</th>
                        <th class="py-3 px-4 text-center font-black">Ficha</th>
                    </tr>
                </thead>
                <tbody class="text-xs divide-y divide-ui-border">
                    @forelse($procedures as $proc)
                        <tr wire:key="proc-hist-{{ $proc->id }}" class="hover:bg-ui-subtle/60 transition">
                            <td class="py-3 px-4 whitespace-nowrap">
                                <div class="flex items-center gap-1.5">
                                    <a href="{{ route('procedures.show', $proc) }}" class="font-mono font-black text-brand-cobalt dark:text-brand-cobalt-light hover:underline text-sm">
                                        #{{ $proc->id }}
                                    </a>
                                    @if($proc->is_high_relevance)
                                        <span class="inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded bg-amber-100 text-amber-900 border border-amber-300 text-[10px] font-black" title="{{ $proc->high_relevance_reason ?: 'Alta Relevancia' }}">
                                            <i class="fa-solid fa-star text-amber-500 text-[9px]" aria-hidden="true"></i>
                                        </span>
                                    @endif
                                </div>
                                <div class="text-[11px] font-mono text-ui-muted">{{ $proc->created_at->format('d/m/Y H:i') }}</div>
                            </td>
                            <td class="py-3 px-4 whitespace-nowrap">
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-bold border {{ $proc->call_id ? 'bg-blue-50 text-blue-800 border-blue-200' : 'bg-indigo-50 text-indigo-800 border-indigo-200' }}">
                                    <i class="fa-solid {{ $proc->call_id ? 'fa-phone' : 'fa-tower-broadcast' }} text-[10px]" aria-hidden="true"></i>
                                    <span>{{ $proc->origin->name ?? 'Sin origen' }}</span>
                                </span>
                            </td>
                            <td class="py-3 px-4">
                                <div class="font-bold text-ui-fg">{{ $proc->sector->name ?? 'N/A' }}</div>
                                <div class="text-[11px] text-ui-muted truncate max-w-xs" title="{{ $proc->exact_address }}">{{ $proc->exact_address }}</div>
                                @if(isset($matchSnippets[$proc->id]))
                                    <div class="mt-1 text-[11px] bg-amber-50 dark:bg-amber-950/40 text-amber-900 dark:text-amber-200 border border-amber-200 dark:border-amber-800/50 rounded px-2 py-0.5">
                                        <span class="font-black">{{ $matchSnippets[$proc->id]['source'] }}:</span>
                                        {{ $matchSnippets[$proc->id]['snippet'] }}
                                    </div>
                                @endif
                            </td>
                            <td class="py-3 px-4 font-semibold text-ui-fg">
                                {{ $proc->procedureType->name ?? 'N/A' }}
                            </td>
                            <td class="py-3 px-4 whitespace-nowrap">
                                <div class="font-bold text-ui-fg">{{ $proc->device->name ?? 'Sin asignar' }}</div>
                                <div class="text-[11px] text-ui-muted">{{ $proc->user->name ?? 'Sistema' }}</div>
                            </td>
                            <td class="py-3 px-4 text-center whitespace-nowrap">
                                <x-cad.procedure-status :status="$proc->status" />
                            </td>
                            <td class="py-3 px-4 text-center whitespace-nowrap">
                                <a href="{{ route('procedures.show', $proc) }}"
                                   class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-brand-cobalt hover:bg-brand-cobalt-deep text-white font-bold text-[11px] transition">
                                    <span>Ver</span>
                                    <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-10 text-center text-ui-muted text-xs">
                                No se encontraron procedimientos con los filtros seleccionados.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($procedures->hasPages())
            <div class="px-4 py-3 border-t border-ui-border">
                {{ $procedures->links() }}
            </div>
        @endif
    </div>
</div>
