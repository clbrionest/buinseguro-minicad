<div>
    @if($canSearch)
        <div x-data="{
                openModal() {
                    $wire.open();
                    setTimeout(() => { $refs.globalSearchInput?.focus(); }, 60);
                }
             }"
             @keydown.window.ctrl.k.prevent="openModal()"
             @keydown.window.meta.k.prevent="openModal()"
             @keydown.escape.window="if ($wire.isOpen) { $wire.close(); }">

            {{-- Botón compacto en Navbar --}}
            <button type="button"
                    @click="openModal()"
                    title="Búsqueda Global (Ctrl + K)"
                    class="inline-flex items-center gap-2 px-2.5 py-1.5 rounded-lg bg-white/10 hover:bg-white/20 text-brand-white border border-white/15 text-xs font-semibold transition">
                <i class="fa-solid fa-magnifying-glass text-[11px] text-brand-lime" aria-hidden="true"></i>
                <span class="hidden xl:inline text-white/80">Buscar...</span>
                <kbd class="hidden xl:inline-block text-[10px] font-mono bg-black/30 text-white/75 px-1.5 py-0.5 rounded border border-white/15">Ctrl K</kbd>
            </button>

            {{-- Modal Paleta de Búsqueda Global --}}
            @if($isOpen)
                <div class="fixed inset-0 z-50 bg-slate-950/75 backdrop-blur-xs flex items-start justify-center pt-14 sm:pt-20 px-4"
                     @click.self="$wire.close()">
                    <div class="bg-ui-card border border-ui-border rounded-2xl shadow-2xl w-full max-w-2xl overflow-hidden text-ui-fg">
                        {{-- Input --}}
                        <div class="flex items-center gap-3 px-4 py-3.5 border-b border-ui-border bg-ui-subtle">
                            <i class="fa-solid fa-magnifying-glass text-brand-cobalt dark:text-brand-cobalt-light text-sm" aria-hidden="true"></i>
                            <input x-ref="globalSearchInput"
                                   type="text"
                                   wire:model.live.debounce.250ms="query"
                                   placeholder="Buscar patente, RUT, nombre, teléfono, dirección, bitácora o llamada..."
                                   class="flex-1 bg-transparent border-0 focus:ring-0 text-sm text-ui-fg placeholder:text-ui-muted">
                            @if($query !== '')
                                <button type="button" wire:click="$set('query', '')" class="text-xs text-ui-muted hover:text-ui-fg font-bold">
                                    Limpiar
                                </button>
                            @endif
                            <button type="button" wire:click="close" class="text-xs font-mono px-1.5 py-0.5 rounded border border-ui-border text-ui-muted hover:text-ui-fg">
                                ESC
                            </button>
                        </div>

                        {{-- Resultados --}}
                        <div class="max-h-[65vh] overflow-y-auto divide-y divide-ui-border">
                            @if(mb_strlen(trim($query)) < 2)
                                <div class="p-6 text-center text-xs text-ui-muted">
                                    Escribe al menos 2 caracteres para buscar en procedimientos, metadatos, bitácoras y llamadas tipificadas.
                                </div>
                            @elseif($procedureResults->isEmpty() && $callResults->isEmpty())
                                <div class="p-6 text-center text-xs text-ui-muted">
                                    Sin coincidencias para <strong class="text-ui-fg">"{{ $query }}"</strong>.
                                </div>
                            @else
                                @if($procedureResults->isNotEmpty())
                                    <div class="p-3 space-y-1.5">
                                        <div class="px-2 text-[10px] font-black uppercase tracking-wider text-ui-muted">
                                            Procedimientos ({{ $procedureResults->count() }})
                                        </div>
                                        @foreach($procedureResults as $item)
                                            <a href="{{ $item['url'] }}"
                                               class="block p-2.5 rounded-xl hover:bg-ui-subtle border border-transparent hover:border-ui-border transition">
                                                <div class="flex items-center justify-between gap-2">
                                                    <div class="flex items-center gap-1.5 flex-wrap">
                                                        <span class="font-mono font-black text-xs text-brand-cobalt dark:text-brand-cobalt-light">#{{ $item['id'] }}</span>
                                                        @if($item['is_high_relevance'])
                                                            <span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-900 text-[9px] font-black">★</span>
                                                        @endif
                                                        <span class="font-bold text-xs text-ui-fg">{{ $item['type'] }}</span>
                                                        <span class="text-[11px] text-ui-muted">· {{ $item['sector'] }}</span>
                                                    </div>
                                                    <span class="text-[10px] font-mono text-ui-muted shrink-0">{{ $item['date'] }}</span>
                                                </div>
                                                <div class="text-[11px] text-ui-muted truncate mt-0.5">{{ $item['address'] }}</div>
                                                @if($item['match_snippet'])
                                                    <div class="mt-1 text-[11px] bg-amber-50 dark:bg-amber-950/40 text-amber-900 dark:text-amber-200 border border-amber-200/70 dark:border-amber-800/50 rounded-md px-2 py-1">
                                                        <span class="font-black">{{ $item['match_source'] }}:</span> {{ $item['match_snippet'] }}
                                                    </div>
                                                @endif
                                            </a>
                                        @endforeach
                                    </div>
                                @endif

                                @if($callResults->isNotEmpty())
                                    <div class="p-3 space-y-1.5">
                                        <div class="px-2 text-[10px] font-black uppercase tracking-wider text-ui-muted">
                                            Llamadas Tipificadas ({{ $callResults->count() }})
                                        </div>
                                        @foreach($callResults as $call)
                                            <a href="{{ $call['url'] }}"
                                               class="block p-2.5 rounded-xl hover:bg-ui-subtle border border-transparent hover:border-ui-border transition">
                                                <div class="flex items-center justify-between gap-2">
                                                    <div class="flex items-center gap-2">
                                                        <span class="font-mono font-bold text-xs text-ui-fg">{{ $call['caller_id'] }}</span>
                                                        <span class="px-1.5 py-0.5 rounded bg-indigo-100 text-indigo-800 text-[10px] font-bold">{{ $call['classification'] }}</span>
                                                    </div>
                                                    <span class="text-[10px] font-mono text-ui-muted">{{ $call['date'] }}</span>
                                                </div>
                                                @if($call['notes'])
                                                    <div class="text-[11px] text-ui-muted mt-0.5">{{ $call['notes'] }}</div>
                                                @endif
                                            </a>
                                        @endforeach
                                    </div>
                                @endif
                            @endif
                        </div>

                        {{-- Footer con salto al Explorador Avanzado --}}
                        @if(mb_strlen(trim($query)) >= 2)
                            <div class="px-4 py-2.5 bg-ui-subtle border-t border-ui-border flex items-center justify-between text-xs">
                                <span class="text-[11px] text-ui-muted">Búsqueda en bitácoras, metadatos y llamadas</span>
                                <a href="{{ route('reports.procedures', ['q' => trim($query)]) }}"
                                   class="font-extrabold text-brand-cobalt dark:text-brand-cobalt-light hover:underline inline-flex items-center gap-1">
                                    <span>Abrir en Explorador Avanzado</span>
                                    <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i>
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    @endif
</div>
