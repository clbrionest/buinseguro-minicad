<div class="py-6 max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-5">

    @if (session()->has('message'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs px-4 py-3 rounded-xl font-bold flex items-center justify-between">
            <span>{{ session('message') }}</span>
            <button type="button" @click="$el.parentElement.remove()" class="text-emerald-700 font-black">✕</button>
        </div>
    @endif

    @if (session()->has('error'))
        <div class="bg-red-50 border border-red-200 text-red-900 text-xs px-4 py-3 rounded-xl font-bold flex items-center justify-between">
            <span>{{ session('error') }}</span>
            <button type="button" @click="$el.parentElement.remove()" class="text-red-700 font-black">✕</button>
        </div>
    @endif

    {{-- Cabecera --}}
    <div class="bg-ui-card border border-ui-border rounded-2xl p-5 shadow-xs flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-extrabold text-ui-fg flex items-center gap-2.5">
                <span class="w-8 h-8 rounded-lg bg-brand-cobalt text-brand-lime inline-flex items-center justify-center text-sm shadow-xs">
                    <i class="fa-solid fa-calendar-check" aria-hidden="true"></i>
                </span>
                <span>Reportes Programados</span>
            </h1>
            <p class="text-xs text-ui-muted mt-1">
                Modelado de plantillas de reporte, visualización bajo demanda y envío automático programado.
            </p>
        </div>

        <button type="button"
                wire:click="openCreateModal"
                class="bg-brand-lime hover:bg-brand-lime-mid text-brand-black font-extrabold text-xs px-4 py-2.5 rounded-lg shadow-xs inline-flex items-center gap-1.5 transition">
            <i class="fa-solid fa-plus" aria-hidden="true"></i>
            <span>Nuevo Reporte</span>
        </button>
    </div>

    {{-- Listado de Reportes --}}
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        @forelse($reports as $rep)
            @php
                $filters = is_array($rep->filters) ? $rep->filters : [];
                $recipientsCount = count(is_array($rep->recipients) ? $rep->recipients : []);
            @endphp
            <div wire:key="sched-rep-{{ $rep->id }}" class="bg-ui-card border border-ui-border rounded-2xl p-4 shadow-xs flex flex-col justify-between gap-3">
                <div class="space-y-2">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <h2 class="font-extrabold text-sm text-ui-fg">{{ $rep->name }}</h2>
                            @if($rep->description)
                                <p class="text-[11px] text-ui-muted mt-0.5">{{ $rep->description }}</p>
                            @endif
                        </div>
                        <button type="button"
                                wire:click="toggleActive({{ $rep->id }})"
                                class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase border {{ $rep->is_active ? 'bg-emerald-100 text-emerald-800 border-emerald-300' : 'bg-slate-100 text-slate-600 border-slate-300' }}">
                            {{ $rep->is_active ? 'Activo' : 'Pausado' }}
                        </button>
                    </div>

                    <div class="flex flex-wrap gap-1.5 text-[10px] font-bold">
                        <span class="px-2 py-0.5 rounded bg-ui-subtle border border-ui-border text-ui-fg">
                            {{ $presetLabels[$rep->date_range_preset] ?? $rep->date_range_preset }}
                        </span>
                        <span class="px-2 py-0.5 rounded bg-brand-cobalt/10 text-brand-cobalt dark:text-brand-cobalt-light border border-brand-cobalt/20">
                            {{ $frequencyLabels[$rep->frequency] ?? $rep->frequency }}
                            @if($rep->frequency !== 'manual') · {{ $rep->schedule_time }} @endif
                        </span>
                        @if(!empty($filters['only_high_relevance']))
                            <span class="px-2 py-0.5 rounded bg-amber-100 text-amber-900 border border-amber-300">
                                ★ Alta Relevancia
                            </span>
                        @endif
                    </div>

                    <div class="text-[11px] text-ui-muted space-y-0.5 pt-1 border-t border-ui-border">
                        <div>Destinatarios: <strong class="text-ui-fg">{{ $recipientsCount }}</strong></div>
                        <div>
                            Última ejecución:
                            <strong class="text-ui-fg font-mono">
                                {{ $rep->last_run_at ? $rep->last_run_at->format('d/m/Y H:i') : 'Nunca' }}
                            </strong>
                            @if($rep->last_status)
                                <span class="text-[10px]">({{ $rep->last_status }})</span>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-1.5 pt-2 border-t border-ui-border">
                    <div class="flex items-center gap-1.5">
                        <a href="{{ route('reports.scheduled.preview', $rep) }}"
                           target="_blank"
                           class="px-2.5 py-1.5 rounded-lg bg-brand-cobalt hover:bg-brand-cobalt-deep text-white text-[11px] font-bold inline-flex items-center gap-1 transition">
                            <i class="fa-solid fa-eye text-[10px]" aria-hidden="true"></i>
                            <span>Ver</span>
                        </a>
                        @if($recipientsCount > 0)
                            <button type="button"
                                    wire:click="runNow({{ $rep->id }})"
                                    wire:confirm="¿Enviar el reporte '{{ $rep->name }}' ahora a {{ $recipientsCount }} destinatario(s)?"
                                    class="px-2.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-bold inline-flex items-center gap-1 transition">
                                <i class="fa-solid fa-paper-plane text-[10px]" aria-hidden="true"></i>
                                <span>Enviar</span>
                            </button>
                        @endif
                    </div>

                    <div class="flex items-center gap-1">
                        <button type="button"
                                wire:click="openEditModal({{ $rep->id }})"
                                class="px-2 py-1.5 rounded-lg border border-ui-border bg-ui-subtle hover:bg-ui-border text-ui-fg text-[11px] font-bold transition"
                                title="Editar">
                            <i class="fa-solid fa-pen" aria-hidden="true"></i>
                        </button>
                        <button type="button"
                                wire:click="deleteReport({{ $rep->id }})"
                                wire:confirm="¿Eliminar el reporte '{{ $rep->name }}'?"
                                class="px-2 py-1.5 rounded-lg border border-red-200 bg-red-50 hover:bg-red-100 text-red-700 text-[11px] font-bold transition"
                                title="Eliminar">
                            <i class="fa-solid fa-trash" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-full bg-ui-card border border-dashed border-ui-border rounded-2xl p-10 text-center space-y-2">
                <p class="text-sm font-bold text-ui-fg">Aún no hay reportes programados</p>
                <p class="text-xs text-ui-muted">Crea tu primera plantilla para visualizarla bajo demanda o enviarla automáticamente por correo.</p>
            </div>
        @endforelse
    </div>

    {{-- Modal Constructor / Programador --}}
    @if($isModalOpen)
        <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/80 backdrop-blur-xs flex items-center justify-center p-4"
             @keydown.escape.window="$wire.closeModal()">
            <div class="bg-ui-card border border-ui-border rounded-2xl shadow-2xl w-full max-w-2xl overflow-hidden my-8">
                <div class="bg-ui-sidebar text-white px-6 py-4 flex items-center justify-between border-b border-white/10">
                    <h3 class="text-base font-extrabold">
                        {{ $editingId ? 'Editar Reporte Programado' : 'Nuevo Reporte Programado' }}
                    </h3>
                    <button type="button" wire:click="closeModal" class="text-white/70 hover:text-white">
                        <i class="fa-solid fa-xmark text-lg" aria-hidden="true"></i>
                    </button>
                </div>

                <form wire:submit.prevent="save" class="p-6 space-y-4 text-xs">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold uppercase text-[10px] text-ui-muted mb-1">Nombre *</label>
                            <input type="text" wire:model="name" placeholder="Ej: Resumen Semanal Alta Relevancia" class="w-full rounded-lg border-ui-border bg-ui-subtle text-ui-fg text-xs py-2">
                            @error('name') <span class="text-red-500 text-[11px] block mt-0.5">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block font-bold uppercase text-[10px] text-ui-muted mb-1">Período</label>
                            <select wire:model="date_range_preset" class="w-full rounded-lg border-ui-border bg-ui-subtle text-ui-fg text-xs py-2 font-semibold">
                                @foreach($presetLabels as $k => $lbl)
                                    <option value="{{ $k }}">{{ $lbl }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block font-bold uppercase text-[10px] text-ui-muted mb-1">Descripción (Opcional)</label>
                        <input type="text" wire:model="description" placeholder="Objetivo o audiencia del reporte..." class="w-full rounded-lg border-ui-border bg-ui-subtle text-ui-fg text-xs py-2">
                    </div>

                    {{-- Filtros del Reporte --}}
                    <div class="p-3.5 rounded-xl bg-ui-subtle border border-ui-border space-y-3">
                        <div class="font-black uppercase text-[10px] tracking-wider text-ui-fg">Filtros</div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                            <div>
                                <label class="block text-[10px] font-bold text-ui-muted mb-0.5">Sector</label>
                                <select wire:model="filter_sector_id" class="w-full rounded-lg border-ui-border bg-ui-card text-ui-fg text-xs py-1.5">
                                    <option value="">Todos</option>
                                    @foreach($sectors as $s)
                                        <option value="{{ $s->id }}">{{ $s->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-ui-muted mb-0.5">Tipo</label>
                                <select wire:model="filter_procedure_type_id" class="w-full rounded-lg border-ui-border bg-ui-card text-ui-fg text-xs py-1.5">
                                    <option value="">Todos</option>
                                    @foreach($procedureTypes as $t)
                                        <option value="{{ $t->id }}">{{ $t->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-ui-muted mb-0.5">Origen</label>
                                <select wire:model="filter_origin_id" class="w-full rounded-lg border-ui-border bg-ui-card text-ui-fg text-xs py-1.5">
                                    <option value="">Todos</option>
                                    @foreach($origins as $o)
                                        <option value="{{ $o->id }}">{{ $o->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-ui-muted mb-0.5">Estado</label>
                                <select wire:model="filter_status" class="w-full rounded-lg border-ui-border bg-ui-card text-ui-fg text-xs py-1.5">
                                    <option value="">Todos</option>
                                    <option value="Pendiente">Pendiente</option>
                                    <option value="En Camino">En Camino</option>
                                    <option value="En el Lugar">En el Lugar</option>
                                    <option value="Derivado">Derivado</option>
                                    <option value="Cerrado">Cerrado</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-ui-muted mb-0.5">Móvil</label>
                                <select wire:model="filter_device_id" class="w-full rounded-lg border-ui-border bg-ui-card text-ui-fg text-xs py-1.5">
                                    <option value="">Todos</option>
                                    @foreach($devices as $d)
                                        <option value="{{ $d->id }}">{{ $d->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="flex items-end pb-1">
                                <label class="inline-flex items-center gap-1.5 font-bold text-ui-fg cursor-pointer">
                                    <input type="checkbox" wire:model="filter_only_high_relevance" class="rounded border-ui-border text-amber-600 focus:ring-amber-500">
                                    <span>★ Alta Relevancia</span>
                                </label>
                            </div>
                        </div>
                    </div>

                    {{-- Secciones --}}
                    <div class="flex flex-wrap gap-4">
                        <label class="inline-flex items-center gap-1.5 font-bold text-ui-fg cursor-pointer">
                            <input type="checkbox" wire:model="sec_kpis" class="rounded border-ui-border text-brand-cobalt">
                            <span>KPIs</span>
                        </label>
                        <label class="inline-flex items-center gap-1.5 font-bold text-ui-fg cursor-pointer">
                            <input type="checkbox" wire:model="sec_breakdowns" class="rounded border-ui-border text-brand-cobalt">
                            <span>Desglose por tipo</span>
                        </label>
                        <label class="inline-flex items-center gap-1.5 font-bold text-ui-fg cursor-pointer">
                            <input type="checkbox" wire:model="sec_procedures_table" class="rounded border-ui-border text-brand-cobalt">
                            <span>Tabla de procedimientos</span>
                        </label>
                        <label class="inline-flex items-center gap-1.5 font-bold text-ui-fg cursor-pointer">
                            <input type="checkbox" wire:model="sec_mask_sensitive" class="rounded border-ui-border text-brand-cobalt">
                            <span>Enmascarar datos sensibles</span>
                        </label>
                    </div>

                    {{-- Programación Automática --}}
                    <div class="p-3.5 rounded-xl bg-ui-subtle border border-ui-border space-y-3">
                        <div class="font-black uppercase text-[10px] tracking-wider text-ui-fg">Programación y Envío</div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                            <div>
                                <label class="block text-[10px] font-bold text-ui-muted mb-0.5">Frecuencia</label>
                                <select wire:model.live="frequency" class="w-full rounded-lg border-ui-border bg-ui-card text-ui-fg text-xs py-1.5 font-semibold">
                                    @foreach($frequencyLabels as $fk => $fl)
                                        <option value="{{ $fk }}">{{ $fl }}</option>
                                    @endforeach
                                </select>
                            </div>

                            @if($frequency === 'weekly')
                                <div>
                                    <label class="block text-[10px] font-bold text-ui-muted mb-0.5">Día de semana</label>
                                    <select wire:model="schedule_day" class="w-full rounded-lg border-ui-border bg-ui-card text-ui-fg text-xs py-1.5">
                                        <option value="1">Lunes</option>
                                        <option value="2">Martes</option>
                                        <option value="3">Miércoles</option>
                                        <option value="4">Jueves</option>
                                        <option value="5">Viernes</option>
                                        <option value="6">Sábado</option>
                                        <option value="7">Domingo</option>
                                    </select>
                                </div>
                            @elseif($frequency === 'monthly')
                                <div>
                                    <label class="block text-[10px] font-bold text-ui-muted mb-0.5">Día del mes (1–28)</label>
                                    <input type="number" wire:model="schedule_day" min="1" max="28" class="w-full rounded-lg border-ui-border bg-ui-card text-ui-fg text-xs py-1.5 font-mono">
                                </div>
                            @endif

                            @if($frequency !== 'manual')
                                <div>
                                    <label class="block text-[10px] font-bold text-ui-muted mb-0.5">Hora de envío</label>
                                    <input type="time" wire:model="schedule_time" class="w-full rounded-lg border-ui-border bg-ui-card text-ui-fg text-xs py-1.5 font-mono">
                                </div>
                            @endif
                        </div>

                        <div>
                            <label class="block text-[10px] font-bold text-ui-muted mb-0.5">Correos destinatarios (separados por coma)</label>
                            <input type="text"
                                   wire:model="recipients_text"
                                   placeholder="direccion@buin.cl, supervisor@buin.cl"
                                   class="w-full rounded-lg border-ui-border bg-ui-card text-ui-fg text-xs py-1.5">
                            @error('recipients_text') <span class="text-red-500 text-[11px] block mt-0.5">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="flex items-center justify-between pt-3 border-t border-ui-border">
                        <label class="inline-flex items-center gap-2 font-bold text-ui-fg cursor-pointer">
                            <input type="checkbox" wire:model="is_active" class="rounded border-ui-border text-emerald-600">
                            <span>Activo</span>
                        </label>

                        <div class="flex items-center gap-2">
                            <button type="button" wire:click="closeModal" class="px-4 py-2 rounded-lg border border-ui-border text-ui-fg font-bold">
                                Cancelar
                            </button>
                            <button type="submit" class="px-5 py-2 rounded-lg bg-brand-cobalt hover:bg-brand-cobalt-deep text-white font-extrabold shadow-xs">
                                Guardar Reporte
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
