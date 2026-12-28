<?php

namespace App\Livewire;

use App\Models\Device;
use App\Models\Origin;
use App\Models\Procedure;
use App\Models\ProcedureType;
use App\Models\Sector;
use App\Models\User;
use Carbon\Carbon;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class ProceduresHistory extends Component
{
    use WithPagination;

    #[Url(as: 'medio')]
    public string $channelScope = ''; // '' | non_phone | phone

    public string $search = '';

    public string $startDate = '';

    public string $endDate = '';

    public $origin_id = '';

    public $sector_id = '';

    public $procedure_type_id = '';

    public $status_filter = '';

    public $device_id = '';

    public $user_id = '';

    public bool $onlyHighRelevance = false;

    public $origins;

    public $sectors;

    public $procedureTypes;

    public $devices;

    public $operators;

    public function mount(): void
    {
        $user = auth()->user();
        abort_unless($user && $user->hasAnyRole(['Administrador', 'Supervisor', 'Operador']), 403);

        $this->startDate = Carbon::now()->subDays(29)->format('Y-m-d');
        $this->endDate = Carbon::now()->format('Y-m-d');

        $this->origins = Origin::orderBy('name')->get();
        $this->sectors = $user->hasAnyRole(['Administrador', 'Supervisor'])
            ? Sector::orderBy('name')->get()
            : $user->sectors()->orderBy('name')->get();
        $this->procedureTypes = ProcedureType::orderBy('name')->get();
        $this->devices = Device::orderBy('name')->get();
        $this->operators = User::orderBy('name')->get();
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
            'onlyHighRelevance',
        ]);
        $this->startDate = Carbon::now()->subDays(29)->format('Y-m-d');
        $this->endDate = Carbon::now()->format('Y-m-d');
        $this->resetPage();
    }

    /**
     * Identifica los IDs de orígenes telefónicos (Central PBX / 1426 / Teléfono / Llamado).
     *
     * @return array<int, int>
     */
    protected function phoneOriginIds(): array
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
        $query = Procedure::with(['origin', 'sector', 'procedureType', 'device', 'user']);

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
            ->when($this->onlyHighRelevance, fn ($q) => $q->where('is_high_relevance', true))
            ->when(trim($this->search) !== '', function ($q) {
                $term = trim($this->search);
                $q->where(function ($sub) use ($term) {
                    if (is_numeric($term)) {
                        $sub->where('id', (int) $term)
                            ->orWhere('caller_phone', 'like', "%{$term}%");
                    } else {
                        $sub->where('exact_address', 'like', "%{$term}%")
                            ->orWhere('caller_name', 'like', "%{$term}%")
                            ->orWhere('caller_phone', 'like', "%{$term}%")
                            ->orWhereHas('origin', fn ($o) => $o->where('name', 'like', "%{$term}%"))
                            ->orWhereHas('procedureType', fn ($t) => $t->where('name', 'like', "%{$term}%"));
                    }
                });
            });

        return $query;
    }

    public function render()
    {
        $phoneOriginIds = $this->phoneOriginIds();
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

        return view('livewire.procedures-history', [
            'procedures' => $procedures,
            'totalCount' => $totalCount,
            'phoneCount' => $phoneCount,
            'nonPhoneCount' => $nonPhoneCount,
            'highRelevanceCount' => $highRelevanceCount,
        ])->layout('layouts.app');
    }
}
