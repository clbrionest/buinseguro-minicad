<div class="py-6 max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

    {{-- Notificaciones Flash --}}
    @if (session()->has('message'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-900 text-sm px-4 py-3 rounded-xl flex items-center justify-between shadow-xs">
            <div class="flex items-center gap-2">
                <i class="fa-solid fa-circle-check text-emerald-600"></i>
                <span class="font-medium">{{ session('message') }}</span>
            </div>
            <button type="button" @click="$el.parentElement.remove()" class="text-emerald-700 hover:text-emerald-900 text-sm font-bold">✕</button>
        </div>
    @endif

    {{-- Encabezado y Filtros --}}
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 bg-white p-5 rounded-2xl border border-gray-200 shadow-xs">
        <div>
            <h2 class="text-2xl font-black text-gray-900 tracking-tight flex items-center gap-2">
                <i class="fa-solid fa-phone-volume text-blue-600"></i>
                Historial Telefónico
            </h2>
            <p class="text-xs text-gray-500 mt-1">
                Registro de llamados entrantes en central, grabaciones de audio y vinculación con casos CAD.
            </p>
        </div>

        <div class="flex flex-col gap-2 w-full md:w-auto items-stretch md:items-end">
            <div class="flex flex-wrap items-center gap-2">
                {{-- Filtro de Estado --}}
                <div class="inline-flex rounded-lg border border-gray-200 bg-gray-50 p-1 text-xs font-bold">
                    <button type="button"
                            wire:click="$set('filterStatus', '')"
                            class="px-3 py-1.5 rounded-md transition {{ $filterStatus === '' ? 'bg-white text-gray-900 shadow-xs font-black' : 'text-gray-600 hover:text-gray-900' }}">
                        Todos
                    </button>
                    <button type="button"
                            wire:click="$set('filterStatus', 'unattended')"
                            class="px-3 py-1.5 rounded-md transition {{ $filterStatus === 'unattended' ? 'bg-red-600 text-white shadow-xs font-black' : 'text-gray-600 hover:text-gray-900' }}">
                        Sin Atender
                    </button>
                    <button type="button"
                            wire:click="$set('filterStatus', 'unlinked')"
                            class="px-3 py-1.5 rounded-md transition {{ $filterStatus === 'unlinked' ? 'bg-amber-500 text-white shadow-xs font-black' : 'text-gray-600 hover:text-gray-900' }}">
                        Sin Caso
                    </button>
                    <button type="button"
                            wire:click="$set('filterStatus', 'linked')"
                            class="px-3 py-1.5 rounded-md transition {{ $filterStatus === 'linked' ? 'bg-indigo-600 text-white shadow-xs font-black' : 'text-gray-600 hover:text-gray-900' }}">
                        Vinculados
                    </button>
                </div>

                {{-- Buscador --}}
                <div class="relative flex-1 sm:w-56">
                    <input wire:model.live.debounce.300ms="search"
                           type="text"
                           placeholder="Buscar número o nota..."
                           class="w-full text-xs rounded-lg border-gray-300 pl-8 pr-3 py-2 shadow-xs focus:ring-blue-500 focus:border-blue-500">
                    <i class="fa-solid fa-magnifying-glass absolute left-2.5 top-2.5 text-gray-400 text-xs"></i>
                </div>
            </div>

            {{-- Filtros por Fecha y Tipificación --}}
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <input type="date" wire:model.live="startDate" aria-label="Fecha desde" class="text-xs rounded-lg border-gray-300 py-1.5 px-2.5 shadow-xs">
                <span class="text-gray-400">—</span>
                <input type="date" wire:model.live="endDate" aria-label="Fecha hasta" class="text-xs rounded-lg border-gray-300 py-1.5 px-2.5 shadow-xs">

                <select wire:model.live="filterClassification" aria-label="Filtrar por tipificación" class="text-xs rounded-lg border-gray-300 py-1.5 pr-7 font-semibold shadow-xs">
                    <option value="">Todas las tipificaciones</option>
                    @foreach($callClassifications as $cOpt)
                        <option value="{{ $cOpt }}">{{ $cOpt }}</option>
                    @endforeach
                </select>

                @if($search || $filterStatus || $startDate || $endDate || $filterClassification)
                    <button type="button"
                            wire:click="clearFilters"
                            class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-700 font-bold transition">
                        Limpiar
                    </button>
                @endif
            </div>
        </div>
    </div>

    {{-- Tabla de Llamadas --}}
    <div class="bg-white shadow-xs rounded-2xl border border-gray-200">
        <div class="overflow-x-auto sm:overflow-visible">
            <table class="min-w-full leading-normal">
                <thead>
                    <tr class="bg-slate-900 text-white text-xs uppercase tracking-wider">
                        <th class="py-3 px-4 text-left font-black rounded-tl-2xl">Fecha / Hora</th>
                        <th class="py-3 px-4 text-left font-black">Número Origen</th>
                        <th class="py-3 px-3 text-center font-black">Estado Llamada</th>
                        <th class="py-3 px-4 text-center font-black">Grabación</th>
                        <th class="py-3 px-4 text-center font-black">Caso Asociado</th>
                        <th class="py-3 px-4 text-center font-black w-32 rounded-tr-2xl">Acciones</th>
                    </tr>
                </thead>
                <tbody class="text-xs divide-y divide-gray-100">
                    @forelse ($calls as $call)
                        <tr wire:key="call-row-{{ $call->id }}" class="hover:bg-slate-50/80 transition {{ $call->procedure_id ? 'bg-indigo-50/20' : '' }}">
                            <td class="py-3 px-4 whitespace-nowrap">
                                <div class="font-bold text-gray-900">{{ $call->created_at->format('d/m/Y') }}</div>
                                <div class="text-[11px] font-mono text-gray-500">{{ $call->created_at->format('H:i:s') }}</div>
                            </td>

                            <td class="py-3 px-4 whitespace-nowrap">
                                <span class="font-mono font-black text-sm text-blue-800 tracking-wider">
                                    {{ $call->caller_id }}
                                </span>
                            </td>

                            <td class="py-3 px-3 text-center whitespace-nowrap">
                                @php
                                    $statusColors = match(strtolower((string) $call->status)) {
                                        'ringing' => 'bg-blue-100 text-blue-800 border-blue-200',
                                        'completed', 'answered' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                                        'hangup' => 'bg-slate-100 text-slate-700 border-slate-200',
                                        default => 'bg-gray-100 text-gray-700 border-gray-200'
                                    };
                                @endphp
                                <span class="{{ $statusColors }} px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase border">
                                    {{ $call->status }}
                                </span>
                            </td>

                            <td class="py-3 px-4 text-center whitespace-nowrap">
                                @if($call->recording_path)
                                    <audio wire:key="call-audio-{{ $call->id }}"
                                           controls
                                           class="h-7 w-40 inline-block"
                                           preload="none"
                                           src="{{ route('calls.play', $call->id) }}">
                                        <source src="{{ route('calls.play', $call->id) }}" type="audio/wav">
                                        Audio no soportado.
                                    </audio>
                                @else
                                    <span class="text-[11px] text-gray-400 italic">Sin audio</span>
                                @endif
                            </td>

                            <td class="py-3 px-4 text-center whitespace-nowrap">
                                @if($call->procedure_id)
                                    <div class="inline-flex flex-col items-center">
                                        <span class="bg-indigo-100 text-indigo-800 px-2.5 py-0.5 rounded-full text-[10px] font-black border border-indigo-200">
                                            ✓ VINCULADO
                                        </span>
                                        <a href="{{ route('procedures.show', $call->procedure_id) }}"
                                           class="text-[11px] font-bold text-indigo-600 hover:text-indigo-900 underline mt-0.5">
                                            Caso #{{ $call->procedure_id }}
                                        </a>
                                    </div>
                                @else
                                    @if($call->classification)
                                        @php
                                            $clsStyle = $classificationStyles[$call->classification] ?? [
                                                'badge' => 'bg-amber-100 text-amber-800 border-amber-300',
                                                'icon' => 'fa-tag',
                                            ];
                                        @endphp
                                        <div class="inline-flex flex-col items-center gap-1">
                                            <div class="inline-flex items-center gap-1.5">
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold border {{ $clsStyle['badge'] }}">
                                                    <i class="fa-solid {{ $clsStyle['icon'] }} text-[10px]" aria-hidden="true"></i>
                                                    <span>{{ $call->classification }}</span>
                                                </span>
                                                <button type="button"
                                                        wire:click="openNoteModal({{ $call->id }})"
                                                        title="{{ $call->notes ? 'Ver descripción de tipificación' : 'Ver detalle de tipificación (sin nota)' }}"
                                                        aria-label="Ver descripción de tipificación de la llamada #{{ $call->id }}"
                                                        class="inline-flex items-center justify-center w-6 h-6 rounded-md border transition {{ $call->notes ? $clsStyle['badge'].' hover:opacity-85' : 'bg-slate-100 border-slate-200 text-slate-500 hover:bg-slate-200' }}">
                                                    <i class="fa-solid {{ $call->notes ? 'fa-comment-dots' : 'fa-circle-info' }} text-[11px]" aria-hidden="true"></i>
                                                </button>
                                            </div>
                                            <span class="text-[9px] text-gray-400">
                                                {{ $call->notes ? 'Con descripción' : 'Sin caso creado' }}
                                            </span>
                                        </div>
                                    @else
                                        <span class="bg-gray-100 text-gray-500 px-2 py-0.5 rounded text-[10px] font-bold border border-gray-200">
                                            SIN CASO
                                        </span>
                                    @endif
                                @endif
                            </td>

                            <td class="py-3 px-4 text-center whitespace-nowrap w-32">
                                <div class="relative inline-block text-left"
                                     x-data="{ open: false }"
                                     @click.outside="open = false"
                                     @keydown.escape.window="open = false">
                                    <button type="button"
                                            @click="open = !open"
                                            class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-bold text-slate-700 shadow-xs hover:bg-slate-50 hover:border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 transition">
                                        <span>Acciones</span>
                                        <i class="fa-solid fa-chevron-down text-[10px] text-slate-400 transition-transform duration-150" :class="{ 'rotate-180': open }"></i>
                                    </button>

                                    <div x-show="open"
                                         x-transition:enter="transition ease-out duration-150"
                                         x-transition:enter-start="opacity-0 scale-95"
                                         x-transition:enter-end="opacity-100 scale-100"
                                         x-transition:leave="transition ease-in duration-75"
                                         x-transition:leave-start="opacity-100 scale-100"
                                         x-transition:leave-end="opacity-0 scale-95"
                                         style="display: none;"
                                         class="absolute right-0 z-50 w-48 rounded-xl bg-white shadow-xl border border-slate-200 py-1.5 {{ $loop->remaining < 2 && $loop->count > 2 ? 'bottom-full mb-1.5 origin-bottom-right' : 'top-full mt-1.5 origin-top-right' }}">
                                        @if($call->procedure_id)
                                            <a href="{{ route('procedures.show', $call->procedure_id) }}"
                                               class="flex items-center gap-2.5 px-3 py-2 text-xs font-bold text-slate-700 hover:bg-blue-50 hover:text-blue-700 transition">
                                                <i class="fa-solid fa-arrow-up-right-from-square w-4 text-center text-blue-600"></i>
                                                <span>Ver Caso #{{ $call->procedure_id }}</span>
                                            </a>
                                            <div class="border-t border-slate-100 my-1"></div>
                                            <button type="button"
                                                    wire:click="unlinkCall({{ $call->id }})"
                                                    wire:confirm="¿Seguro que deseas desvincular esta llamada del Caso #{{ $call->procedure_id }}?"
                                                    @click="open = false"
                                                    class="w-full flex items-center gap-2.5 px-3 py-2 text-xs font-bold text-red-600 hover:bg-red-50 transition text-left">
                                                <i class="fa-solid fa-link-slash w-4 text-center text-red-500"></i>
                                                <span>Desvincular Caso</span>
                                            </button>
                                        @else
                                            {{-- 1. Crear nuevo caso a partir de este llamado --}}
                                            <button type="button"
                                                    wire:click="$dispatch('openModal', { caller_id: '{{ $call->caller_id }}', call_id: {{ $call->id }} })"
                                                    @click="open = false"
                                                    class="w-full flex items-center gap-2.5 px-3 py-2 text-xs font-bold text-slate-700 hover:bg-emerald-50 hover:text-emerald-700 transition text-left">
                                                <i class="fa-solid fa-plus-circle w-4 text-center text-emerald-600"></i>
                                                <span>Crear Caso</span>
                                            </button>

                                            {{-- 2. Amarrar a un caso ya existente --}}
                                            <button type="button"
                                                    wire:click="openLinkModal({{ $call->id }})"
                                                    @click="open = false"
                                                    class="w-full flex items-center gap-2.5 px-3 py-2 text-xs font-bold text-slate-700 hover:bg-indigo-50 hover:text-indigo-700 transition text-left">
                                                <i class="fa-solid fa-link w-4 text-center text-indigo-600"></i>
                                                <span>Amarrar Caso</span>
                                            </button>

                                            <div class="border-t border-slate-100 my-1"></div>

                                            {{-- 3. Tipificar (si fue broma o informativo sin caso) --}}
                                            <button type="button"
                                                    wire:click="openClassifyModal({{ $call->id }})"
                                                    @click="open = false"
                                                    class="w-full flex items-center gap-2.5 px-3 py-2 text-xs font-bold text-slate-700 hover:bg-amber-50 hover:text-amber-700 transition text-left">
                                                <i class="fa-solid fa-tag w-4 text-center text-amber-500"></i>
                                                <span>{{ $call->classification ? 'Editar Tipificación' : 'Tipificar Llamada' }}</span>
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center text-gray-400 text-sm">
                                <i class="fa-solid fa-phone-slash text-3xl mb-2 text-gray-300 block"></i>
                                No se encontraron registros telefónicos con los filtros aplicados.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="px-6 py-4 bg-gray-50 border-t border-gray-200 rounded-b-2xl">
            {{ $calls->links() }}
        </div>
    </div>

    {{-- MODAL 1: AMARRAR LLAMADA A CASO EXISTENTE --}}
    @if($isLinkModalOpen && $selectedCallForLinking)
        <div class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-black/60 backdrop-blur-xs">
            <div class="relative bg-white rounded-2xl max-w-3xl w-full shadow-2xl border border-gray-200 overflow-hidden">
                
                {{-- Encabezado Modal --}}
                <div class="px-6 py-4 bg-slate-900 text-white flex justify-between items-center border-b border-white/10">
                    <div>
                        <span class="text-[10px] font-black uppercase tracking-widest text-emerald-400 block">
                            TELEFONÍA & TRAZABILIDAD
                        </span>
                        <h3 class="text-base font-black flex items-center gap-2">
                            <i class="fa-solid fa-link text-indigo-400"></i>
                            Amarrar Llamada a Caso Existente
                        </h3>
                    </div>
                    <button type="button"
                            wire:click="closeLinkModal"
                            class="text-gray-400 hover:text-white p-1 focus:outline-none">
                        <i class="fa-solid fa-xmark text-lg"></i>
                    </button>
                </div>

                {{-- Cuerpo del Modal --}}
                <div class="p-6 space-y-4">
                    {{-- Tarjeta Resumen de la Llamada --}}
                    <div class="p-4 bg-slate-50 border border-slate-200 rounded-xl flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
                        <div>
                            <span class="text-[10px] font-bold uppercase text-slate-500 block">Llamada Seleccionada</span>
                            <div class="text-lg font-black text-slate-900 font-mono">
                                {{ $selectedCallForLinking->caller_id }}
                                <span class="text-xs font-semibold text-slate-500 font-sans">(Anexo: {{ $selectedCallForLinking->extension ?: '0' }})</span>
                            </div>
                            <div class="text-xs text-slate-500">
                                Recibida: {{ $selectedCallForLinking->created_at->format('d/m/Y H:i:s') }}
                            </div>
                        </div>

                        @if($selectedCallForLinking->recording_path)
                            <div class="w-full sm:w-auto">
                                <label class="text-[10px] font-bold uppercase text-slate-600 block mb-1">Escuchar Grabación:</label>
                                <audio wire:key="modal-call-audio-{{ $selectedCallForLinking->id }}"
                                       controls
                                       class="h-8 w-full sm:w-48"
                                       preload="none"
                                       src="{{ route('calls.play', $selectedCallForLinking->id) }}">
                                    <source src="{{ route('calls.play', $selectedCallForLinking->id) }}" type="audio/wav">
                                </audio>
                            </div>
                        @endif
                    </div>

                    {{-- Buscador de Casos y Nota Opcional --}}
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold uppercase text-slate-700 mb-1">
                                <i class="fa-solid fa-magnifying-glass text-slate-400 mr-1"></i>
                                Buscar Caso Principal (Folio, Dirección, Sector, Tipo)
                            </label>
                            <input type="text"
                                   wire:model.live.debounce.300ms="procedureSearch"
                                   placeholder="Ej: 45, San Martín, Robo, María González..."
                                   class="w-full text-xs rounded-lg border-gray-300 py-2 shadow-xs focus:ring-indigo-500 focus:border-indigo-500">
                            @error('procedureSearch') <span class="text-red-500 text-xs mt-1 block font-semibold">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase text-slate-700 mb-1">
                                <i class="fa-solid fa-note-sticky text-slate-400 mr-1"></i>
                                Nota de Vinculación en Bitácora (Opcional)
                            </label>
                            <input type="text"
                                   wire:model="linkNote"
                                   placeholder="Ej: Vecino vuelve a llamar consultando demora de móvil..."
                                   class="w-full text-xs rounded-lg border-gray-300 py-2 shadow-xs focus:ring-indigo-500 focus:border-indigo-500">
                            @error('linkNote') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-600 cursor-pointer">
                            <input type="checkbox" wire:model.live="showClosedProceduresInLink" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                            <span>Incluir casos cerrados en la lista</span>
                        </label>
                        <span class="text-[11px] text-slate-500">
                            Se excluyen automáticamente los casos anexos (duplicados).
                        </span>
                    </div>

                    {{-- Lista de Casos Candidatos --}}
                    <div>
                        <div class="flex justify-between items-center mb-2">
                            <span class="text-[10px] font-extrabold uppercase text-slate-500">
                                {{ $procedureSearch ? 'Resultados de Búsqueda:' : 'Casos Activos Sugeridos / Recientes:' }}
                            </span>
                            <span class="text-[10px] text-slate-400">
                                Mostrando {{ $availableProcedures->count() }} casos
                            </span>
                        </div>

                        <div class="max-h-72 overflow-y-auto space-y-2 border border-slate-200 rounded-xl p-2 bg-slate-50/50">
                            @php
                                $callPhoneSuffix = \App\Models\Procedure::normalizePhoneSuffix($selectedCallForLinking->caller_id);
                            @endphp
                            @forelse($availableProcedures as $proc)
                                @php
                                    $procPhoneSuffix = \App\Models\Procedure::normalizePhoneSuffix($proc->caller_phone);
                                    $isSamePhone = $callPhoneSuffix !== '' && $procPhoneSuffix !== '' && $callPhoneSuffix === $procPhoneSuffix;
                                    $isClosedProc = $proc->status === 'Cerrado';
                                @endphp
                                <div class="bg-white p-3 rounded-lg border {{ $isSamePhone ? 'border-emerald-300 ring-1 ring-emerald-200' : ($isClosedProc ? 'border-amber-200' : 'border-slate-200') }} shadow-xs flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 hover:border-indigo-300 transition">
                                    <div class="space-y-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="font-black text-sm text-slate-900">#{{ $proc->id }}</span>
                                            <span class="px-2 py-0.5 rounded text-[10px] font-black uppercase bg-indigo-100 text-indigo-800">
                                                {{ $proc->procedureType->name ?? 'Caso' }}
                                            </span>
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase {{ $isClosedProc ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-700' }}">
                                                {{ $proc->status }}
                                            </span>
                                            @if($isSamePhone)
                                                <span class="px-1.5 py-0.5 rounded text-[9px] font-bold bg-emerald-100 text-emerald-800">
                                                    Mismo Teléfono
                                                </span>
                                            @endif
                                            @if($isClosedProc)
                                                <span class="px-1.5 py-0.5 rounded text-[9px] font-bold bg-amber-100 text-amber-800">
                                                    ⚠️ Caso ya cerrado
                                                </span>
                                            @endif
                                        </div>
                                        <div class="text-xs text-slate-700 font-medium">
                                            <i class="fa-solid fa-location-dot text-slate-400 text-[10px]"></i>
                                            {{ $proc->exact_address ?: 'Sin dirección' }}
                                            @if($proc->sector)
                                                <span class="text-slate-400 font-normal">({{ $proc->sector->name }})</span>
                                            @endif
                                        </div>
                                        <div class="text-[11px] text-slate-500">
                                            Solicitante: <span class="font-bold">{{ $proc->caller_name ?: 'Anónimo' }}</span>
                                            @if($proc->caller_phone)
                                                <span class="font-mono">({{ $proc->caller_phone }})</span>
                                            @endif
                                            • {{ $proc->created_at->format('d/m/Y H:i') }}
                                        </div>
                                    </div>

                                    <button type="button"
                                            wire:click="linkCallToProcedure({{ $proc->id }})"
                                            class="w-full sm:w-auto shrink-0 bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs px-3 py-2 rounded-lg shadow-xs transition flex items-center justify-center gap-1.5">
                                        <i class="fa-solid fa-link"></i>
                                        <span>Vincular a este Caso</span>
                                    </button>
                                </div>
                            @empty
                                <div class="py-8 text-center text-slate-400 text-xs">
                                    <i class="fa-solid fa-folder-open text-2xl mb-1 block text-slate-300"></i>
                                    No se encontraron casos con el término "{{ $procedureSearch }}".
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>

                {{-- Footer Modal --}}
                <div class="px-6 py-3 bg-slate-50 border-t border-slate-200 flex justify-end">
                    <button type="button"
                            wire:click="closeLinkModal"
                            class="px-4 py-2 bg-white border border-slate-300 rounded-lg text-xs font-bold text-slate-700 hover:bg-slate-50 transition">
                        Cerrar
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- MODAL 2: TIPIFICACIÓN DE LLAMADA (Broma, Consulta, etc.) --}}
    @if($isClassifyModalOpen)
        @php
            $isSinAudioSelected = $this->isClassificationWithoutAudio();
        @endphp
        <div class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-black/60 backdrop-blur-xs">
            <div class="relative bg-white rounded-2xl max-w-lg w-full shadow-2xl border border-gray-200 overflow-hidden">
                <div class="px-6 py-4 bg-slate-900 text-white flex justify-between items-center border-b border-white/10">
                    <h3 class="text-sm font-black flex items-center gap-2">
                        <i class="fa-solid fa-tag text-amber-400"></i>
                        Tipificar Llamada sin Procedimiento
                    </h3>
                    <button type="button" wire:click="closeClassifyModal" class="text-gray-400 hover:text-white p-1">
                        <i class="fa-solid fa-xmark text-lg"></i>
                    </button>
                </div>
                
                <div class="p-6 space-y-4">
                    <div>
                        <label class="block text-xs font-bold uppercase text-gray-700 mb-1">Motivo / Clasificación *</label>
                        <select wire:model.live="classification" class="w-full text-xs border-gray-300 rounded-lg shadow-xs focus:border-blue-500 focus:ring focus:ring-blue-200 font-semibold">
                            <option value="">-- Seleccione un motivo --</option>
                            @foreach($callClassifications as $cOption)
                                <option value="{{ $cOption }}">{{ $cOption }}</option>
                            @endforeach
                        </select>
                        @error('classification') <span class="text-red-500 text-xs mt-1 block font-semibold">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <div class="flex items-center justify-between gap-2 mb-1">
                            <label class="block text-xs font-bold uppercase text-gray-700">
                                Descripción del Llamado
                                @if($isSinAudioSelected)
                                    <span class="text-[10px] font-medium text-slate-400 normal-case">(Opcional para llamada sin audio)</span>
                                @else
                                    <span class="text-red-600">*</span>
                                @endif
                            </label>

                            <button type="button"
                                    wire:click="$toggle('showTemplatePicker')"
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md border border-indigo-200 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-[11px] font-bold transition">
                                <i class="fa-solid fa-wand-magic-sparkles text-[10px]" aria-hidden="true"></i>
                                <span>{{ $showTemplatePicker ? 'Ocultar plantillas' : 'Usar plantilla' }}</span>
                            </button>
                        </div>

                        @if($showTemplatePicker)
                            <div class="mb-2.5 p-2.5 rounded-xl bg-slate-50 border border-slate-200 space-y-1.5 max-h-48 overflow-y-auto">
                                <div class="text-[10px] font-extrabold uppercase tracking-wider text-slate-500 px-1">
                                    Seleccione una plantilla precargada:
                                </div>
                                @forelse($callNoteTemplates ?? [] as $tpl)
                                    <button type="button"
                                            wire:key="call-tpl-{{ $tpl['id'] }}"
                                            wire:click="applyCallNoteTemplate('{{ $tpl['id'] }}')"
                                            class="w-full text-left p-2 rounded-lg bg-white border border-slate-200 hover:border-indigo-300 hover:bg-indigo-50 transition">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-xs font-bold text-slate-800">{{ $tpl['name'] }}</span>
                                            @if(! empty($tpl['default_classification']))
                                                <span class="text-[9px] font-bold px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 shrink-0">
                                                    {{ $tpl['default_classification'] }}
                                                </span>
                                            @endif
                                        </div>
                                        <p class="text-[11px] text-slate-500 mt-0.5 line-clamp-2">{{ $tpl['body'] }}</p>
                                    </button>
                                @empty
                                    <p class="text-xs text-slate-400 italic px-1">No hay plantillas configuradas.</p>
                                @endforelse
                            </div>
                        @endif

                        <textarea wire:model="notes"
                                  rows="3"
                                  class="w-full text-xs border-gray-300 rounded-lg shadow-xs focus:border-blue-500 focus:ring focus:ring-blue-200"
                                  placeholder="{{ $isSinAudioSelected ? 'Observación opcional...' : 'Describa el motivo del llamado o seleccione una plantilla arriba...' }}"></textarea>
                        @error('notes') <span class="text-red-500 text-xs mt-1 block font-semibold">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div class="px-6 py-3 bg-gray-50 border-t border-gray-200 flex justify-end gap-2">
                    <button type="button" wire:click="closeClassifyModal" class="px-4 py-2 bg-white border border-gray-300 rounded-lg text-xs font-bold text-gray-700 hover:bg-gray-50">
                        Cancelar
                    </button>
                    <button type="button" wire:click="saveClassification" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs font-bold shadow-xs">
                        Guardar Tipificación
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- MODAL 3: DETALLE / DESCRIPCIÓN DE TIPIFICACIÓN --}}
    @if($isNoteModalOpen && $selectedCallForNote)
        <div class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-black/60 backdrop-blur-xs"
             role="dialog"
             aria-modal="true"
             aria-labelledby="call-note-modal-title"
             @keydown.escape.window="$wire.closeNoteModal()">
            <div class="relative bg-white rounded-2xl max-w-md w-full shadow-2xl border border-gray-200 overflow-hidden">
                <div class="px-6 py-4 bg-slate-900 text-white flex justify-between items-center border-b border-white/10">
                    <div>
                        <span class="text-[10px] font-black uppercase tracking-widest text-amber-300 block">
                            LLAMADA TIPIFICADA
                        </span>
                        <h3 id="call-note-modal-title" class="text-sm font-black flex items-center gap-2">
                            <i class="fa-solid fa-comment-dots text-amber-400" aria-hidden="true"></i>
                            <span>Detalle de Tipificación</span>
                        </h3>
                    </div>
                    <button type="button"
                            wire:click="closeNoteModal"
                            aria-label="Cerrar detalle de tipificación"
                            class="text-gray-300 hover:text-white p-1 rounded-md focus:outline-none">
                        <i class="fa-solid fa-xmark text-lg" aria-hidden="true"></i>
                    </button>
                </div>

                <div class="p-6 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-200">
                        <div>
                            <span class="text-[10px] font-bold uppercase text-slate-500 block">Número Origen</span>
                            <span class="font-mono font-black text-sm text-slate-900">{{ $selectedCallForNote->caller_id }}</span>
                        </div>
                        <div class="text-right">
                            <span class="text-[10px] font-bold uppercase text-slate-500 block">Fecha / Hora</span>
                            <span class="font-mono text-xs font-bold text-slate-700">{{ $selectedCallForNote->created_at->format('d/m/Y H:i:s') }}</span>
                        </div>
                    </div>

                    @php
                        $noteClsStyle = $classificationStyles[$selectedCallForNote->classification] ?? [
                            'badge' => 'bg-amber-100 text-amber-800 border-amber-300',
                            'icon' => 'fa-tag',
                        ];
                    @endphp
                    <div>
                        <span class="text-[10px] font-bold uppercase text-slate-500 block mb-1">Motivo / Clasificación</span>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-black border {{ $noteClsStyle['badge'] }}">
                            <i class="fa-solid {{ $noteClsStyle['icon'] }} text-[10px]" aria-hidden="true"></i>
                            <span>{{ $selectedCallForNote->classification }}</span>
                        </span>
                    </div>

                    <div>
                        <span class="text-[10px] font-bold uppercase text-slate-500 block mb-1">Descripción / Notas de Tipificación</span>
                        @if(filled($selectedCallForNote->notes))
                            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 text-sm text-slate-800 whitespace-pre-line leading-relaxed">
                                {{ $selectedCallForNote->notes }}
                            </div>
                        @else
                            <div class="p-3.5 rounded-xl bg-slate-50 border border-dashed border-slate-300 text-xs text-slate-500 italic">
                                No se registraron notas adicionales al tipificar esta llamada.
                            </div>
                        @endif
                    </div>
                </div>

                <div class="px-6 py-3 bg-gray-50 border-t border-gray-200 flex justify-between items-center gap-2">
                    <button type="button"
                            wire:click="editClassificationFromNoteModal"
                            class="px-3.5 py-2 bg-amber-500 hover:bg-amber-600 text-white rounded-lg text-xs font-bold shadow-xs inline-flex items-center gap-1.5 transition">
                        <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i>
                        <span>Editar Tipificación</span>
                    </button>
                    <button type="button"
                            wire:click="closeNoteModal"
                            class="px-4 py-2 bg-white border border-gray-300 rounded-lg text-xs font-bold text-gray-700 hover:bg-gray-50 transition">
                        Cerrar
                    </button>
                </div>
            </div>
        </div>
    @endif

</div>
