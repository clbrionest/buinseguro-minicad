<?php

namespace App\Livewire;

use App\Exports\ProceduresExport;
use App\Models\AuditLog;
use App\Models\Call;
use App\Models\Device;
use App\Models\Procedure;
use App\Models\ProcedureType;
use App\Models\Sector;
use App\Models\User;
use Carbon\Carbon;
use Livewire\Component;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;

class ReportsOverview extends Component
{
    use WithPagination;

    // Filtros
    public $startDate;

    public $endDate;

    public $sector_id = '';

    public $procedure_type_id = '';

    public $status_filter = '';

    public $device_id = '';

    public $user_id = '';

    public bool $onlyHighRelevance = false;

    public string $activePreset = '30d';

    // Catálogos para los selects
    public $sectors;

    public $procedureTypes;

    public $devices;

    public $operators;

    public function mount(): void
    {
        $user = auth()->user();
        abort_unless($user && $user->hasAnyRole(['Administrador', 'Supervisor', 'Operador']), 403);

        $this->startDate = Carbon::now()->subDays(30)->format('Y-m-d');
        $this->endDate = Carbon::now()->format('Y-m-d');

        $this->sectors = $this->isFullReportAccess()
            ? Sector::orderBy('name')->get()
            : $user->sectors()->orderBy('name')->get();
        $this->procedureTypes = ProcedureType::orderBy('name')->get();
        $this->devices = Device::orderBy('name')->get();
        $this->operators = $this->isFullReportAccess() ? User::orderBy('name')->get() : collect();
    }

    public function isFullReportAccess(): bool
    {
        return (bool) auth()->user()?->hasAnyRole(['Administrador', 'Supervisor']);
    }

    public function updating($field): void
    {
        if (in_array($field, ['startDate', 'endDate'], true)) {
            $this->activePreset = '';
        }
        $this->resetPage();
    }

    public function updated(): void
    {
        $this->updateMap();
    }

    public function applyDatePreset(string $preset): void
    {
        $today = Carbon::now();

        match ($preset) {
            'today' => [
                $this->startDate = $today->format('Y-m-d'),
                $this->endDate = $today->format('Y-m-d'),
            ],
            '7d' => [
                $this->startDate = $today->copy()->subDays(6)->format('Y-m-d'),
                $this->endDate = $today->format('Y-m-d'),
            ],
            '30d' => [
                $this->startDate = $today->copy()->subDays(29)->format('Y-m-d'),
                $this->endDate = $today->format('Y-m-d'),
            ],
            'this_month' => [
                $this->startDate = $today->copy()->startOfMonth()->format('Y-m-d'),
                $this->endDate = $today->format('Y-m-d'),
            ],
            'last_month' => [
                $this->startDate = $today->copy()->subMonthNoOverflow()->startOfMonth()->format('Y-m-d'),
                $this->endDate = $today->copy()->subMonthNoOverflow()->endOfMonth()->format('Y-m-d'),
            ],
            default => null,
        };

        $this->activePreset = $preset;
        $this->resetPage();
        $this->updateMap();
    }

    public function clearFilters(): void
    {
        $this->sector_id = '';
        $this->procedure_type_id = '';
        $this->status_filter = '';
        $this->device_id = '';
        $this->user_id = '';
        $this->onlyHighRelevance = false;
        $this->applyDatePreset('30d');
    }

    public function exportToExcel()
    {
        abort_unless(auth()->user()?->hasAnyRole(['Administrador', 'Supervisor']), 403);

        $fileName = 'Reporte_Procedimientos_'.now()->format('Y-m-d_H-i').'.xlsx';

        AuditLog::record(
            'procedure.export',
            'Reportes',
            "Exportación Excel de procedimientos ({$this->startDate} a {$this->endDate}).",
            null,
            [
                'format' => 'xlsx',
                'start_date' => $this->startDate,
                'end_date' => $this->endDate,
                'sector_id' => $this->sector_id ?: null,
                'procedure_type_id' => $this->procedure_type_id ?: null,
                'device_id' => $this->device_id ?: null,
                'status' => $this->status_filter ?: null,
                'user_id' => $this->user_id ?: null,
                'only_high_relevance' => $this->onlyHighRelevance,
            ]
        );

        return Excel::download(new ProceduresExport(
            $this->startDate,
            $this->endDate,
            $this->sector_id,
            $this->procedure_type_id,
            $this->device_id,
            $this->status_filter,
            $this->user_id,
            $this->onlyHighRelevance
        ), $fileName);
    }

    public function getExecutivePdfUrlProperty(): string
    {
        return route('reports.executive', array_filter([
            'start_date' => $this->startDate,
            'end_date' => $this->endDate,
            'sector_id' => $this->sector_id ?: null,
            'procedure_type_id' => $this->procedure_type_id ?: null,
            'device_id' => $this->device_id ?: null,
            'status' => $this->status_filter ?: null,
            'user_id' => $this->user_id ?: null,
            'only_high_relevance' => $this->onlyHighRelevance ? 1 : null,
        ], fn ($v) => ! is_null($v) && $v !== ''));
    }

    public function updateMap(): void
    {
        if (! $this->isFullReportAccess()) {
            return;
        }

        $query = Procedure::whereNotNull('latitude')->whereNotNull('longitude');

        if ($this->startDate && $this->endDate) {
            $query->whereBetween('created_at', [$this->startDate.' 00:00:00', $this->endDate.' 23:59:59']);
        }

        if ($this->procedure_type_id) {
            $query->where('procedure_type_id', $this->procedure_type_id);
        }

        if ($this->sector_id) {
            $query->where('sector_id', $this->sector_id);
        }

        if ($this->status_filter) {
            $query->where('status', $this->status_filter);
        }

        if ($this->device_id) {
            $query->where('device_id', $this->device_id);
        }

        if ($this->user_id) {
            $query->where('user_id', $this->user_id);
        }

        if ($this->onlyHighRelevance) {
            $query->where('is_high_relevance', true);
        }

        $coordinates = $query->get(['latitude', 'longitude'])->map(fn ($item) => [
            'lat' => (float) $item->latitude,
            'lng' => (float) $item->longitude,
        ])->toArray();

        $this->dispatch('update-heatmap', data: $coordinates);
    }

    /**
     * Compila todos los indicadores estadísticos para un conjunto de filtros (reutilizable por vista y PDF ejecutivo).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public static function compileStatistics(array $filters): array
    {
        $startDate = $filters['start_date'] ?? Carbon::now()->subDays(29)->format('Y-m-d');
        $endDate = $filters['end_date'] ?? Carbon::now()->format('Y-m-d');
        $sectorId = $filters['sector_id'] ?? null;
        $typeId = $filters['procedure_type_id'] ?? null;
        $statusFilter = $filters['status'] ?? null;
        $deviceId = $filters['device_id'] ?? null;
        $userId = $filters['user_id'] ?? null;
        $onlyHighRelevance = (bool) ($filters['only_high_relevance'] ?? false);
        $allowedSectorIds = $filters['allowed_sector_ids'] ?? null;

        $baseQuery = Procedure::query()
            ->when(is_array($allowedSectorIds), fn ($q) => $q->whereIn('procedures.sector_id', ! empty($allowedSectorIds) ? $allowedSectorIds : [-1]))
            ->when($startDate, fn ($q) => $q->whereDate('procedures.created_at', '>=', $startDate))
            ->when($endDate, fn ($q) => $q->whereDate('procedures.created_at', '<=', $endDate))
            ->when($sectorId, fn ($q) => $q->where('procedures.sector_id', $sectorId))
            ->when($typeId, fn ($q) => $q->where('procedures.procedure_type_id', $typeId))
            ->when($statusFilter, fn ($q) => $q->where('procedures.status', $statusFilter))
            ->when($deviceId, fn ($q) => $q->where('procedures.device_id', $deviceId))
            ->when($userId, fn ($q) => $q->where('procedures.user_id', $userId))
            ->when($onlyHighRelevance, fn ($q) => $q->where('procedures.is_high_relevance', true));

        $totalCases = (clone $baseQuery)->count();
        $closedCases = (clone $baseQuery)->where('procedures.status', 'Cerrado')->count();

        // Variación vs período anterior equivalente
        $casesDeltaPercent = null;
        $previousPeriodCases = null;
        if ($startDate && $endDate) {
            $startCarbon = Carbon::parse($startDate)->startOfDay();
            $endCarbon = Carbon::parse($endDate)->endOfDay();
            $daysSpan = max(1, (int) $startCarbon->diffInDays($endCarbon) + 1);
            $prevEnd = $startCarbon->copy()->subDay()->format('Y-m-d');
            $prevStart = $startCarbon->copy()->subDays($daysSpan)->format('Y-m-d');

            $previousPeriodCases = Procedure::query()
                ->when(is_array($allowedSectorIds), fn ($q) => $q->whereIn('procedures.sector_id', ! empty($allowedSectorIds) ? $allowedSectorIds : [-1]))
                ->whereDate('procedures.created_at', '>=', $prevStart)
                ->whereDate('procedures.created_at', '<=', $prevEnd)
                ->when($sectorId, fn ($q) => $q->where('procedures.sector_id', $sectorId))
                ->when($typeId, fn ($q) => $q->where('procedures.procedure_type_id', $typeId))
                ->when($statusFilter, fn ($q) => $q->where('procedures.status', $statusFilter))
                ->when($deviceId, fn ($q) => $q->where('procedures.device_id', $deviceId))
                ->when($userId, fn ($q) => $q->where('procedures.user_id', $userId))
                ->when($onlyHighRelevance, fn ($q) => $q->where('procedures.is_high_relevance', true))
                ->count();

            if ($previousPeriodCases > 0) {
                $casesDeltaPercent = round((($totalCases - $previousPeriodCases) / $previousPeriodCases) * 100, 1);
            } elseif ($totalCases > 0) {
                $casesDeltaPercent = 100.0;
            } else {
                $casesDeltaPercent = 0.0;
            }
        }

        // Selección liviana para SLA, distribución horaria, tendencia diaria y metadatos de derivación/cierre
        $lightCases = (clone $baseQuery)->select([
            'procedures.id',
            'procedures.created_at',
            'procedures.dispatched_at',
            'procedures.arrived_at',
            'procedures.status',
            'procedures.metadata',
            'procedures.device_id',
        ])->get();

        $dispatchedList = $lightCases->filter(fn ($p) => ! is_null($p->dispatched_at));
        $arrivedList = $lightCases->filter(fn ($p) => ! is_null($p->arrived_at));

        $avgDispatchSla = $dispatchedList->count() > 0
            ? round($dispatchedList->avg(fn ($p) => $p->created_at->diffInMinutes($p->dispatched_at)), 1)
            : null;

        $avgArrivalSla = $arrivedList->count() > 0
            ? round($arrivedList->avg(fn ($p) => ($p->dispatched_at ?? $p->created_at)->diffInMinutes($p->arrived_at)), 1)
            : null;

        // Distribución horaria (00:00 - 23:00), tendencia diaria, derivaciones y resoluciones
        $hoursCount = array_fill(0, 24, 0);
        $dailyCounts = [];
        $derivationsCounts = [];
        $resolutionsCounts = [];
        $deviceArrivalBuckets = [];

        foreach ($lightCases as $case) {
            $hr = (int) $case->created_at->format('G');
            $hoursCount[$hr]++;

            $dayKey = $case->created_at->format('Y-m-d');
            $dailyCounts[$dayKey] = ($dailyCounts[$dayKey] ?? 0) + 1;

            $meta = is_array($case->metadata) ? $case->metadata : [];
            $derivedTo = trim((string) ($meta['_derived_to'] ?? ''));
            if ($derivedTo !== '') {
                $derivationsCounts[$derivedTo] = ($derivationsCounts[$derivedTo] ?? 0) + 1;
            }

            $closureRes = trim((string) ($meta['_closure_resolution'] ?? ''));
            if ($closureRes !== '') {
                $resolutionsCounts[$closureRes] = ($resolutionsCounts[$closureRes] ?? 0) + 1;
            }

            if ($case->device_id && $case->arrived_at) {
                $mins = ($case->dispatched_at ?? $case->created_at)->diffInMinutes($case->arrived_at);
                $deviceArrivalBuckets[$case->device_id][] = $mins;
            }
        }

        ksort($dailyCounts);
        arsort($derivationsCounts);
        arsort($resolutionsCounts);

        $dailyLabels = array_map(fn ($d) => Carbon::parse($d)->format('d/m'), array_keys($dailyCounts));
        $dailyValues = array_values($dailyCounts);

        // Gráfico 1: Por Sector
        $sectorRows = (clone $baseQuery)
            ->join('sectors', 'procedures.sector_id', '=', 'sectors.id')
            ->selectRaw('sectors.name as sector_name, count(procedures.id) as total')
            ->groupBy('sectors.name')
            ->orderByDesc('total')
            ->get();

        // Gráfico 2: Top 8 Tipos
        $typeRows = (clone $baseQuery)
            ->join('procedure_types', 'procedures.procedure_type_id', '=', 'procedure_types.id')
            ->selectRaw('procedure_types.name as type_name, count(procedures.id) as total')
            ->groupBy('procedure_types.name')
            ->orderByDesc('total')
            ->limit(8)
            ->get();

        // Ranking por Operador
        $operatorStats = (clone $baseQuery)
            ->join('users', 'procedures.user_id', '=', 'users.id')
            ->selectRaw("users.name as operator_name, count(procedures.id) as total, sum(case when procedures.status = 'Cerrado' then 1 else 0 end) as closed_total")
            ->groupBy('users.id', 'users.name')
            ->orderByDesc('total')
            ->limit(10)
            ->get();

        // Ranking por Móvil
        $deviceStats = (clone $baseQuery)
            ->join('devices', 'procedures.device_id', '=', 'devices.id')
            ->selectRaw("devices.id as device_id, devices.name as device_name, count(procedures.id) as total, sum(case when procedures.status = 'Cerrado' then 1 else 0 end) as closed_total")
            ->groupBy('devices.id', 'devices.name')
            ->orderByDesc('total')
            ->limit(10)
            ->get()
            ->map(function ($row) use ($deviceArrivalBuckets) {
                $bucket = $deviceArrivalBuckets[$row->device_id] ?? [];
                $row->avg_arrival_min = ! empty($bucket) ? round(array_sum($bucket) / count($bucket), 1) : null;

                return $row;
            });

        // Telefonía del período
        $callsQuery = Call::query()
            ->when($startDate, fn ($q) => $q->whereDate('created_at', '>=', $startDate))
            ->when($endDate, fn ($q) => $q->whereDate('created_at', '<=', $endDate));

        $totalCalls = (clone $callsQuery)->count();
        $linkedCalls = (clone $callsQuery)->whereNotNull('procedure_id')->count();
        $classifiedCalls = (clone $callsQuery)->whereNull('procedure_id')->whereNotNull('classification')->count();
        $unattendedCalls = (clone $callsQuery)->whereNull('procedure_id')->whereNull('classification')->count();
        $callConversionRate = $totalCalls > 0 ? round(($linkedCalls / $totalCalls) * 100, 1) : 0.0;

        $callClassificationsBreakdown = (clone $callsQuery)
            ->whereNotNull('classification')
            ->selectRaw('classification, count(*) as total')
            ->groupBy('classification')
            ->orderByDesc('total')
            ->limit(6)
            ->get();

        $hourlyLabels = collect(range(0, 23))->map(fn ($h) => str_pad((string) $h, 2, '0', STR_PAD_LEFT).':00')->toArray();
        $hourlyValues = array_values($hoursCount);

        return [
            'totalCases' => $totalCases,
            'closedCases' => $closedCases,
            'previousPeriodCases' => $previousPeriodCases,
            'casesDeltaPercent' => $casesDeltaPercent,
            'avgDispatchSla' => $avgDispatchSla,
            'avgArrivalSla' => $avgArrivalSla,
            'sectorLabels' => $sectorRows->pluck('sector_name')->toArray(),
            'sectorValues' => $sectorRows->pluck('total')->map(fn ($v) => (int) $v)->toArray(),
            'typeLabels' => $typeRows->pluck('type_name')->toArray(),
            'typeValues' => $typeRows->pluck('total')->map(fn ($v) => (int) $v)->toArray(),
            'hourlyLabels' => $hourlyLabels,
            'hourlyValues' => $hourlyValues,
            'dailyLabels' => $dailyLabels,
            'dailyValues' => $dailyValues,
            'derivationsTop' => array_slice($derivationsCounts, 0, 8, true),
            'resolutionsTop' => array_slice($resolutionsCounts, 0, 8, true),
            'operatorStats' => $operatorStats,
            'deviceStats' => $deviceStats,
            'totalCalls' => $totalCalls,
            'linkedCalls' => $linkedCalls,
            'classifiedCalls' => $classifiedCalls,
            'unattendedCalls' => $unattendedCalls,
            'callConversionRate' => $callConversionRate,
            'callClassificationsBreakdown' => $callClassificationsBreakdown,
        ];
    }

    public function render()
    {
        $isFullAccess = $this->isFullReportAccess();
        $allowedSectorIds = $isFullAccess
            ? null
            : auth()->user()->sectors->pluck('id')->all();

        $stats = self::compileStatistics([
            'start_date' => $this->startDate,
            'end_date' => $this->endDate,
            'sector_id' => $this->sector_id,
            'procedure_type_id' => $this->procedure_type_id,
            'status' => $this->status_filter,
            'device_id' => $this->device_id,
            'user_id' => $isFullAccess ? $this->user_id : null,
            'only_high_relevance' => $this->onlyHighRelevance,
            'allowed_sector_ids' => $allowedSectorIds,
        ]);

        // Sincronizar los 4 gráficos Chart.js en vivo tras cualquier cambio de filtro
        $this->dispatch('update-charts', charts: [
            'sector' => ['labels' => $stats['sectorLabels'], 'values' => $stats['sectorValues']],
            'types' => ['labels' => $stats['typeLabels'], 'values' => $stats['typeValues']],
            'hourly' => ['labels' => $stats['hourlyLabels'], 'values' => $stats['hourlyValues']],
            'daily' => ['labels' => $stats['dailyLabels'], 'values' => $stats['dailyValues']],
        ]);

        $procedures = $isFullAccess
            ? Procedure::with(['sector', 'procedureType', 'device', 'user'])
                ->when($this->startDate, fn ($q) => $q->whereDate('procedures.created_at', '>=', $this->startDate))
                ->when($this->endDate, fn ($q) => $q->whereDate('procedures.created_at', '<=', $this->endDate))
                ->when($this->sector_id, fn ($q) => $q->where('procedures.sector_id', $this->sector_id))
                ->when($this->procedure_type_id, fn ($q) => $q->where('procedures.procedure_type_id', $this->procedure_type_id))
                ->when($this->status_filter, fn ($q) => $q->where('procedures.status', $this->status_filter))
                ->when($this->device_id, fn ($q) => $q->where('procedures.device_id', $this->device_id))
                ->when($this->user_id, fn ($q) => $q->where('procedures.user_id', $this->user_id))
                ->when($this->onlyHighRelevance, fn ($q) => $q->where('procedures.is_high_relevance', true))
                ->orderBy('procedures.created_at', 'desc')
                ->paginate(15)
            : null;

        return view('livewire.reports-overview', array_merge($stats, [
            'isBasicMode' => ! $isFullAccess,
            'procedures' => $procedures,
            'chartLabels' => json_encode($stats['sectorLabels']),
            'chartValues' => json_encode($stats['sectorValues']),
            'typeLabels' => json_encode($stats['typeLabels']),
            'typeValues' => json_encode($stats['typeValues']),
            'hourlyLabels' => json_encode($stats['hourlyLabels']),
            'hourlyValues' => json_encode($stats['hourlyValues']),
            'dailyLabelsJson' => json_encode($stats['dailyLabels']),
            'dailyValuesJson' => json_encode($stats['dailyValues']),
        ]))->layout('layouts.app');
    }
}
