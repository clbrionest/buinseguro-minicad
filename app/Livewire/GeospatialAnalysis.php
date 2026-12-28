<?php

namespace App\Livewire;

use App\Models\Device;
use App\Models\Procedure;
use App\Models\ProcedureType;
use App\Models\Sector;
use Carbon\Carbon;
use Livewire\Component;

class GeospatialAnalysis extends Component
{
    // Filtros geoespaciales
    public string $startDate = '';

    public string $endDate = '';

    public string $activePreset = '30d';

    public $sector_id = '';

    public $procedure_type_id = '';

    public $status_filter = '';

    public $device_id = '';

    public string $timeSlot = ''; // '' | madrugada | manana | tarde | noche

    public string $dayGroup = ''; // '' | weekdays | weekend

    public bool $onlyHighRelevance = false;

    // Parámetros de detección de Focos Críticos (Hotspots)
    public int $hotspotThreshold = 3;

    public int $hotspotRadiusMeters = 150;

    // Catálogos
    public $sectors;

    public $procedureTypes;

    public $devices;

    public function mount(): void
    {
        abort_unless(auth()->user()?->hasAnyRole(['Administrador', 'Supervisor']), 403);

        $this->startDate = Carbon::now()->subDays(29)->format('Y-m-d');
        $this->endDate = Carbon::now()->format('Y-m-d');

        $this->sectors = Sector::orderBy('name')->get();
        $this->procedureTypes = ProcedureType::orderBy('name')->get();
        $this->devices = Device::orderBy('name')->get();
    }

    public function updating($field): void
    {
        if (in_array($field, ['startDate', 'endDate'], true)) {
            $this->activePreset = '';
        }
    }

    public function applyDatePreset(string $preset): void
    {
        $today = Carbon::now();

        match ($preset) {
            '7d' => [
                $this->startDate = $today->copy()->subDays(6)->format('Y-m-d'),
                $this->endDate = $today->format('Y-m-d'),
            ],
            '30d' => [
                $this->startDate = $today->copy()->subDays(29)->format('Y-m-d'),
                $this->endDate = $today->format('Y-m-d'),
            ],
            '90d' => [
                $this->startDate = $today->copy()->subDays(89)->format('Y-m-d'),
                $this->endDate = $today->format('Y-m-d'),
            ],
            'this_month' => [
                $this->startDate = $today->copy()->startOfMonth()->format('Y-m-d'),
                $this->endDate = $today->format('Y-m-d'),
            ],
            default => null,
        };

        $this->activePreset = $preset;
    }

    public function clearFilters(): void
    {
        $this->sector_id = '';
        $this->procedure_type_id = '';
        $this->status_filter = '';
        $this->device_id = '';
        $this->timeSlot = '';
        $this->dayGroup = '';
        $this->onlyHighRelevance = false;
        $this->hotspotThreshold = 3;
        $this->hotspotRadiusMeters = 150;
        $this->applyDatePreset('30d');
    }

    /**
     * Agrupa puntos cercanos dentro de $radiusMeters y devuelve focos con >= $threshold casos.
     *
     * @param  array<int, array<string, mixed>>  $points
     * @return array<int, array<string, mixed>>
     */
    public static function computeHotspots(array $points, int $threshold = 3, int $radiusMeters = 150): array
    {
        $threshold = max(2, $threshold);
        $radiusMeters = max(50, min(1000, $radiusMeters));
        $count = count($points);

        if ($count < $threshold) {
            return [];
        }

        $visited = array_fill(0, $count, false);
        $hotspots = [];

        for ($i = 0; $i < $count; $i++) {
            if ($visited[$i]) {
                continue;
            }

            $seed = $points[$i];
            $cluster = [$seed];
            $visited[$i] = true;

            for ($j = $i + 1; $j < $count; $j++) {
                if ($visited[$j]) {
                    continue;
                }

                $dist = Procedure::calculateDistanceMeters(
                    $seed['lat'],
                    $seed['lng'],
                    $points[$j]['lat'],
                    $points[$j]['lng']
                );

                if (! is_null($dist) && $dist <= $radiusMeters) {
                    $cluster[] = $points[$j];
                    $visited[$j] = true;
                }
            }

            if (count($cluster) >= $threshold) {
                $avgLat = round(array_sum(array_column($cluster, 'lat')) / count($cluster), 6);
                $avgLng = round(array_sum(array_column($cluster, 'lng')) / count($cluster), 6);

                $typeCounts = [];
                foreach ($cluster as $pt) {
                    $t = $pt['type'] ?: 'Sin categoría';
                    $typeCounts[$t] = ($typeCounts[$t] ?? 0) + 1;
                }
                arsort($typeCounts);

                $breakdown = [];
                foreach (array_slice($typeCounts, 0, 4, true) as $tName => $tCnt) {
                    $breakdown[] = "{$tName}: {$tCnt}";
                }

                $hotspots[] = [
                    'lat' => $avgLat,
                    'lng' => $avgLng,
                    'count' => count($cluster),
                    'sector' => $seed['sector'] ?: 'Sin sector',
                    'address' => $seed['address'] ?: 'Zona focalizada',
                    'top_type' => array_key_first($typeCounts) ?? 'Procedimiento',
                    'breakdown' => implode(' · ', $breakdown),
                ];
            }
        }

        usort($hotspots, fn ($a, $b) => $b['count'] <=> $a['count']);

        return array_slice($hotspots, 0, 25);
    }

    /**
     * Construye los datos geoespaciales filtrados.
     *
     * @return array<string, mixed>
     */
    protected function buildGeospatialDataset(): array
    {
        $rows = Procedure::with(['sector:id,name', 'procedureType:id,name'])
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->when($this->startDate !== '', fn ($q) => $q->whereDate('created_at', '>=', $this->startDate))
            ->when($this->endDate !== '', fn ($q) => $q->whereDate('created_at', '<=', $this->endDate))
            ->when($this->sector_id, fn ($q) => $q->where('sector_id', $this->sector_id))
            ->when($this->procedure_type_id, fn ($q) => $q->where('procedure_type_id', $this->procedure_type_id))
            ->when($this->status_filter, fn ($q) => $q->where('status', $this->status_filter))
            ->when($this->device_id, fn ($q) => $q->where('device_id', $this->device_id))
            ->when($this->onlyHighRelevance, fn ($q) => $q->where('is_high_relevance', true))
            ->orderBy('created_at', 'asc')
            ->get(['id', 'latitude', 'longitude', 'created_at', 'sector_id', 'procedure_type_id', 'status', 'exact_address']);

        $points = [];
        $sectorCounts = [];
        $hourCounts = array_fill(0, 24, 0);
        $uniqueDates = [];

        foreach ($rows as $proc) {
            $hour = (int) $proc->created_at->format('G');
            $dayOfWeek = (int) $proc->created_at->dayOfWeekIso; // 1=Lun .. 7=Dom

            // Filtro franja horaria
            if ($this->timeSlot === 'madrugada' && ($hour < 0 || $hour > 5)) {
                continue;
            }
            if ($this->timeSlot === 'manana' && ($hour < 6 || $hour > 11)) {
                continue;
            }
            if ($this->timeSlot === 'tarde' && ($hour < 12 || $hour > 17)) {
                continue;
            }
            if ($this->timeSlot === 'noche' && ($hour < 18 || $hour > 23)) {
                continue;
            }

            // Filtro días de la semana
            if ($this->dayGroup === 'weekdays' && $dayOfWeek >= 6) {
                continue;
            }
            if ($this->dayGroup === 'weekend' && $dayOfWeek <= 5) {
                continue;
            }

            $dateStr = $proc->created_at->format('Y-m-d');
            $sectorName = $proc->sector->name ?? 'Sin sector';

            $points[] = [
                'id' => $proc->id,
                'lat' => (float) $proc->latitude,
                'lng' => (float) $proc->longitude,
                'date' => $dateStr,
                'date_label' => $proc->created_at->format('d/m/Y'),
                'hour' => $hour,
                'type' => $proc->procedureType->name ?? 'Procedimiento',
                'sector' => $sectorName,
                'status' => $proc->status,
                'address' => $proc->exact_address,
            ];

            $sectorCounts[$sectorName] = ($sectorCounts[$sectorName] ?? 0) + 1;
            $hourCounts[$hour]++;
            $uniqueDates[$dateStr] = $proc->created_at->format('d/m');
        }

        arsort($sectorCounts);
        $topSector = array_key_first($sectorCounts) ?? 'S/D';

        $peakHour = null;
        $maxHourCount = max($hourCounts);
        if ($maxHourCount > 0) {
            $peakIdx = array_search($maxHourCount, $hourCounts, true);
            $peakHour = str_pad((string) $peakIdx, 2, '0', STR_PAD_LEFT).':00';
        }

        $hotspots = self::computeHotspots($points, $this->hotspotThreshold, $this->hotspotRadiusMeters);

        $timelineDates = [];
        foreach ($uniqueDates as $iso => $shortLabel) {
            $timelineDates[] = ['iso' => $iso, 'label' => $shortLabel];
        }

        return [
            'points' => $points,
            'hotspots' => $hotspots,
            'dates' => $timelineDates,
            'summary' => [
                'total_points' => count($points),
                'total_hotspots' => count($hotspots),
                'top_sector' => $topSector,
                'peak_hour' => $peakHour ?? 'S/D',
            ],
        ];
    }

    public function render()
    {
        $dataset = $this->buildGeospatialDataset();

        $this->dispatch('update-geospatial-data', payload: $dataset);

        return view('livewire.geospatial-analysis', [
            'dataset' => $dataset,
            'hotspots' => $dataset['hotspots'],
            'summary' => $dataset['summary'],
        ])->layout('layouts.app');
    }
}
