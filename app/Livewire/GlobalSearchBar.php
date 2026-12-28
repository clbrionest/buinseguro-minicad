<?php

namespace App\Livewire;

use App\Models\Call;
use App\Models\Procedure;
use App\Services\ProcedureSearchIndexService;
use Illuminate\Support\Str;
use Livewire\Component;

class GlobalSearchBar extends Component
{
    public bool $isOpen = false;

    public string $query = '';

    public function open(): void
    {
        abort_unless(auth()->user()?->hasAnyRole(['Administrador', 'Supervisor', 'Operador']), 403);
        $this->isOpen = true;
    }

    public function close(): void
    {
        $this->isOpen = false;
        $this->query = '';
    }

    public function render()
    {
        $user = auth()->user();
        $canSearch = $user && $user->hasAnyRole(['Administrador', 'Supervisor', 'Operador']);
        $term = trim($this->query);

        $procedureResults = collect();
        $callResults = collect();

        if ($canSearch && mb_strlen($term) >= 2) {
            $procQuery = Procedure::with(['sector:id,name', 'procedureType:id,name', 'origin:id,name', 'logs:id,procedure_id,action_type,description']);

            if (! $user->hasAnyRole(['Administrador', 'Supervisor'])) {
                $allowedSectors = $user->sectors->pluck('id')->all();
                $procQuery->whereIn('sector_id', ! empty($allowedSectors) ? $allowedSectors : [-1]);
            }

            ProcedureSearchIndexService::applySearchToQuery($procQuery, $term);

            $procedureResults = $procQuery
                ->orderByDesc('created_at')
                ->limit(8)
                ->get()
                ->map(function (Procedure $proc) use ($term): array {
                    $match = ProcedureSearchIndexService::extractMatchSnippet($proc, $term);

                    return [
                        'id' => $proc->id,
                        'date' => $proc->created_at?->format('d/m/Y H:i'),
                        'type' => $proc->procedureType?->name ?? 'Procedimiento',
                        'sector' => $proc->sector?->name ?? 'Sin sector',
                        'address' => $proc->exact_address,
                        'status' => $proc->status,
                        'is_high_relevance' => (bool) $proc->is_high_relevance,
                        'match_source' => $match['source'] ?? null,
                        'match_snippet' => $match['snippet'] ?? null,
                        'url' => route('procedures.show', $proc->id),
                    ];
                });

            // También buscar en Llamadas Tipificadas (sin caso o con nota)
            $callResults = Call::query()
                ->whereNotNull('classification')
                ->where(function ($q) use ($term) {
                    $q->where('caller_id', 'like', "%{$term}%")
                        ->orWhere('classification', 'like', "%{$term}%")
                        ->orWhere('notes', 'like', "%{$term}%");
                })
                ->orderByDesc('created_at')
                ->limit(5)
                ->get()
                ->map(fn (Call $c): array => [
                    'id' => $c->id,
                    'date' => $c->created_at?->format('d/m/Y H:i'),
                    'caller_id' => $c->caller_id,
                    'classification' => $c->classification,
                    'notes' => Str::limit((string) ($c->notes ?? ''), 110),
                    'url' => route('reports.calls', ['search' => $c->caller_id]),
                ]);
        }

        return view('livewire.global-search-bar', [
            'canSearch' => $canSearch,
            'procedureResults' => $procedureResults,
            'callResults' => $callResults,
        ]);
    }
}
