<?php

namespace App\Livewire;

use App\Exports\ProceduresExport;
use App\Models\AuditLog;
use App\Models\Device;
use App\Models\Origin;
use App\Models\Procedure;
use App\Models\ProcedureType;
use App\Models\Sector;
use App\Models\SystemCatalogItem;
use App\Models\User;
use App\Services\ProcedureSearchIndexService;
use Carbon\Carbon;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;

class ProceduresHistory extends Component
{
    use WithPagination;

    #[Url(as: 'medio')]
    public string $channelScope = ''; // '' | non_phone | phone

    #[Url(as: 'q')]
    public string $search = '';

    public string $startDate = '';

    public string $endDate = '';

    public $origin_id = '';

    public $sector_id = '';

    public $procedure_type_id = '';

    public $status_filter = '';

    public $device_id = '';

    public $user_id = '';

    public string $derivedTo = '';

    public string $closureResolution = '';

    public bool $onlyHighRelevance = false;

    public $origins;

    public $sectors;

    public $procedureTypes;

    public $devices;

    public $operators;

    /** @var array<int, string> */
    public array $resolutionOptions = [];

    public function mount(): void
    {
        $user = auth()->user();
        abort_unless($user && $user->hasAnyRole(['Administrador', 'Supervisor', 'Operador']), 403);

        // Si llega con búsqueda global (?q=...), ampliamos el rango para no perder resultados históricos
        $this->startDate = trim($this->search) !== ''
            ? ''
            : Carbon::now()->subDays(29)->format('Y-m-d');
        $this->endDate = Carbon::now()->format('Y-m-d');

        $this->origins = Origin::orderBy('name')->get();
        $this->sectors = $user->hasAnyRole(['Administrador', 'Supervisor'])
            ? Sector::orderBy('name')->get()
            : $user->sectors()->orderBy('name')->get();
        $this->procedureTypes = ProcedureType::orderBy('name')->get();
        $this->devices = Device::orderBy('name')->get();
        $this->operators = User::orderBy('name')->get();
        $this->resolutionOptions = SystemCatalogItem::namesFor('procedure_resolutions', [
            'DERIVADO A CARABINEROS',
            'DERIVADO A BOMBEROS',
            'DERIVADO A SAMU / SAPU',
            'DERIVADO A PDI',
            'SOLUCIONADO EN EL LUGAR',
            'SIN NOVEDAD',
        ]);
    }

    public function updating($field): void
    {
        if ($field !== 'page') {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset([
            'channelScope',
            'search',
            'origin_id',
            'sector_id',
            'procedure_type_id',
            'status_filter',
            'device_id',
            'user_id',
            'derivedTo',
            'closureResolution',
            'onlyHighRelevance',
        ]);
        $this->startDate = Carbon::now()->subDays(29)->format('Y-m-d');
        $this->endDate = Carbon::now()->format('Y-m-d');
        $this->resetPage();
    }

    public function canExport(): bool
    {
        return (bool) auth()->user()?->hasAnyRole(['Administrador', 'Supervisor']);
    }

    public function exportToExcel()
    {
        abort_unless($this->canExport(), 403);

        $fileName = 'Explorador_Procedimientos_'.now()->format('Y-m-d_H-i').'.xlsx';

        AuditLog::record(
            'procedure.export',
            'Buscador Global',
            'Exportación Excel desde Explorador de Procedimientos'.(trim($this->search) !== '' ? " (Búsqueda: \"{$this->search}\")" : '').'.',
            null,
            [
                'format' => 'xlsx',
                'search' => trim($this->search) ?: null,
                'start_date' => $this->startDate ?: null,
                'end_date' => $this->endDate ?: null,
                'origin_id' => $this->origin_id ?: null,
                'sector_id' => $this->sector_id ?: null,
                'only_high_relevance' => $this->onlyHighRelevance,
            ]
        );

        return Excel::download(new ProceduresExport(
            $this->startDate ?: null,
            $this->endDate ?: null,
            $this->sector_id ?: null,
            $this->procedure_type_id ?: null,
            $this->device_id ?: null,
            $this->status_filter ?: null,
            $this->user_id ?: null,
            $this->onlyHighRelevance,
            trim($this->search) ?: null,
            $this->origin_id ?: null,
            $this->derivedTo ?: null,
            $this->closureResolution ?: null
        ), $fileName);
    }

    public function getFilteredPrintUrlProperty(): string
    {
        return route('reports.procedures.print', array_filter([
            'q' => trim($this->search) ?: null,
            'start_date' => $this->startDate ?: null,
            'end_date' => $this->endDate ?: null,
            'medio' => $this->channelScope ?: null,
            'origin_id' => $this->origin_id ?: null,
            'sector_id' => $this->sector_id ?: null,
            'procedure_type_id' => $this->procedure_type_id ?: null,
            'status' => $this->status_filter ?: null,
            'device_id' => $this->device_id ?: null,
            'user_id' => $this->user_id ?: null,
            'derived_to' => $this->derivedTo ?: null,
            'closure_resolution' => $this->closureResolution ?: null,
            'only_high_relevance' => $this->onlyHighRelevance ? 1 : null,
        ], fn ($v) => ! is_null($v) && $v !== ''));
    }

    /**
     * Identifica los IDs de orígenes telefónicos (Central PBX / 1426 / Teléfono / Llamado).
     *
     * @return array<int, int>
     */
    public static function phoneOriginIds(): array
    {
        return Origin::query()
            ->get(['id', 'name'])
            ->filter(function (Origin $origin): bool {
                $name = mb_strtolower((string) $origin->name);

                return str_contains($name, '1426')
                    || str_contains($name, 'telé')
                    || str_contains($name, 'telef')
                    || str_contains($name, 'central')
                    || str_contains($name, 'pbx')
                    || str_contains($name, 'llamad');
            })
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
    }

    protected function baseQuery()
    {
        $user = auth()->user();
        $query = Procedure::with(['origin', 'sector', 'procedureType', 'device', 'user', 'logs:id,procedure_id,action_type,description']);

        if ($user && ! $user->hasAnyRole(['Administrador', 'Supervisor'])) {
            $allowedSectors = $user->sectors->pluck('id')->all();
            $query->whereIn('sector_id', ! empty($allowedSectors) ? $allowedSectors : [-1]);
        }

        $query
            ->when($this->startDate !== '', fn ($q) => $q->whereDate('created_at', '>=', $this->startDate))
            ->when($this->endDate !== '', fn ($q) => $q->whereDate('created_at', '<=', $this->endDate))
            ->when($this->origin_id, fn ($q) => $q->where('origin_id', $this->origin_id))
            ->when($this->sector_id, fn ($q) => $q->where('sector_id', $this->sector_id))
            ->when($this->procedure_type_id, fn ($q) => $q->where('procedure_type_id', $this->procedure_type_id))
            ->when($this->status_filter, fn ($q) => $q->where('status', $this->status_filter))
            ->when($this->device_id, fn ($q) => $q->where('device_id', $this->device_id))
            ->when($this->user_id, fn ($q) => $q->where('user_id', $this->user_id))
            ->when($this->derivedTo !== '', fn ($q) => $q->where('metadata->_derived_to', $this->derivedTo))
            ->when($this->closureResolution !== '', fn ($q) => $q->where('metadata->_closure_resolution', $this->closureResolution))
            ->when($this->onlyHighRelevance, fn ($q) => $q->where('is_high_relevance', true));

        if (trim($this->search) !== '') {
            ProcedureSearchIndexService::applySearchToQuery($query, $this->search);
        }

        return $query;
    }

    public function render()
    {
        $phoneOriginIds = self::phoneOriginIds();
        $scopedBase = $this->baseQuery();

        $totalCount = (clone $scopedBase)->count();
        $phoneCount = (clone $scopedBase)
            ->where(function ($q) use ($phoneOriginIds) {
                $q->whereNotNull('call_id');
                if (! empty($phoneOriginIds)) {
                    $q->orWhereIn('origin_id', $phoneOriginIds);
                }
            })
            ->count();
        $nonPhoneCount = max(0, $totalCount - $phoneCount);
        $highRelevanceCount = (clone $scopedBase)->where('is_high_relevance', true)->count();

        $listQuery = clone $scopedBase;
        if ($this->channelScope === 'phone') {
            $listQuery->where(function ($q) use ($phoneOriginIds) {
                $q->whereNotNull('call_id');
                if (! empty($phoneOriginIds)) {
                    $q->orWhereIn('origin_id', $phoneOriginIds);
                }
            });
        } elseif ($this->channelScope === 'non_phone') {
            $listQuery->whereNull('call_id');
            if (! empty($phoneOriginIds)) {
                $listQuery->where(function ($q) use ($phoneOriginIds) {
                    $q->whereNull('origin_id')
                        ->orWhereNotIn('origin_id', $phoneOriginIds);
                });
            }
        }

        $procedures = $listQuery->orderBy('created_at', 'desc')->paginate(20);

        $matchSnippets = [];
        if (trim($this->search) !== '') {
            foreach ($procedures as $proc) {
                $match = ProcedureSearchIndexService::extractMatchSnippet($proc, $this->search);
                if ($match) {
                    $matchSnippets[$proc->id] = $match;
                }
            }
        }

        return view('livewire.procedures-history', [
            'procedures' => $procedures,
            'matchSnippets' => $matchSnippets,
            'canExport' => $this->canExport(),
            'totalCount' => $totalCount,
            'phoneCount' => $phoneCount,
            'nonPhoneCount' => $nonPhoneCount,
            'highRelevanceCount' => $highRelevanceCount,
        ])->layout('layouts.app');
    }
}
