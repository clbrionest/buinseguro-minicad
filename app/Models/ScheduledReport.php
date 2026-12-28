<?php

namespace App\Models;

use App\Livewire\ReportsOverview;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class ScheduledReport extends Model
{
    protected $fillable = [
        'name',
        'description',
        'created_by_user_id',
        'date_range_preset',
        'filters',
        'sections',
        'frequency',
        'schedule_day',
        'schedule_time',
        'recipients',
        'is_active',
        'last_run_at',
        'last_status',
    ];

    protected $casts = [
        'filters' => 'array',
        'sections' => 'array',
        'recipients' => 'array',
        'is_active' => 'boolean',
        'schedule_day' => 'integer',
        'last_run_at' => 'datetime',
    ];

    public const PRESET_LABELS = [
        'last_24h' => 'Últimas 24 horas',
        'last_7d' => 'Últimos 7 días',
        'last_30d' => 'Últimos 30 días',
        'this_month' => 'Mes actual',
        'last_month' => 'Mes anterior',
    ];

    public const FREQUENCY_LABELS = [
        'manual' => 'Solo bajo demanda',
        'daily' => 'Diario',
        'weekly' => 'Semanal',
        'monthly' => 'Mensual',
    ];

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    /**
     * Resuelve el rango de fechas efectivo según el preset configurado.
     *
     * @return array{start: string, end: string}
     */
    public function resolveDateWindow(?Carbon $reference = null): array
    {
        $now = ($reference ? $reference->copy() : now());

        return match ($this->date_range_preset) {
            'last_24h' => [
                'start' => $now->copy()->subDay()->format('Y-m-d'),
                'end' => $now->format('Y-m-d'),
            ],
            'last_7d' => [
                'start' => $now->copy()->subDays(6)->format('Y-m-d'),
                'end' => $now->format('Y-m-d'),
            ],
            'last_30d' => [
                'start' => $now->copy()->subDays(29)->format('Y-m-d'),
                'end' => $now->format('Y-m-d'),
            ],
            'this_month' => [
                'start' => $now->copy()->startOfMonth()->format('Y-m-d'),
                'end' => $now->format('Y-m-d'),
            ],
            'last_month' => [
                'start' => $now->copy()->subMonthNoOverflow()->startOfMonth()->format('Y-m-d'),
                'end' => $now->copy()->subMonthNoOverflow()->endOfMonth()->format('Y-m-d'),
            ],
            default => [
                'start' => $now->copy()->subDays(6)->format('Y-m-d'),
                'end' => $now->format('Y-m-d'),
            ],
        };
    }

    /**
     * Compila estadísticas y listado de procedimientos para vista previa o envío por correo.
     *
     * @return array<string, mixed>
     */
    public function compileReportData(?Carbon $reference = null): array
    {
        $window = $this->resolveDateWindow($reference);
        $filters = is_array($this->filters) ? $this->filters : [];
        $sections = array_merge([
            'kpis' => true,
            'breakdowns' => true,
            'procedures_table' => true,
            'mask_sensitive' => false,
        ], is_array($this->sections) ? $this->sections : []);

        $stats = ReportsOverview::compileStatistics([
            'start_date' => $window['start'],
            'end_date' => $window['end'],
            'sector_id' => $filters['sector_id'] ?? null,
            'procedure_type_id' => $filters['procedure_type_id'] ?? null,
            'status' => $filters['status'] ?? null,
            'device_id' => $filters['device_id'] ?? null,
            'only_high_relevance' => (bool) ($filters['only_high_relevance'] ?? false),
        ]);

        $procedures = Procedure::with(['sector', 'procedureType', 'origin', 'device', 'user'])
            ->whereDate('created_at', '>=', $window['start'])
            ->whereDate('created_at', '<=', $window['end'])
            ->when(! empty($filters['sector_id']), fn ($q) => $q->where('sector_id', $filters['sector_id']))
            ->when(! empty($filters['procedure_type_id']), fn ($q) => $q->where('procedure_type_id', $filters['procedure_type_id']))
            ->when(! empty($filters['origin_id']), fn ($q) => $q->where('origin_id', $filters['origin_id']))
            ->when(! empty($filters['status']), fn ($q) => $q->where('status', $filters['status']))
            ->when(! empty($filters['device_id']), fn ($q) => $q->where('device_id', $filters['device_id']))
            ->when(! empty($filters['only_high_relevance']), fn ($q) => $q->where('is_high_relevance', true))
            ->orderBy('created_at', 'desc')
            ->limit(200)
            ->get();

        return [
            'report' => $this,
            'startDate' => $window['start'],
            'endDate' => $window['end'],
            'stats' => $stats,
            'sections' => $sections,
            'procedures' => $procedures,
            'generatedAt' => ($reference ? $reference->copy() : now()),
        ];
    }

    /**
     * Evalúa si el reporte programado debe ejecutarse en el instante indicado.
     */
    public function isDueAt(?Carbon $now = null): bool
    {
        if (! $this->is_active || $this->frequency === 'manual') {
            return false;
        }

        $recipients = array_filter(is_array($this->recipients) ? $this->recipients : []);
        if (empty($recipients)) {
            return false;
        }

        $current = ($now ? $now->copy() : now());
        $targetTime = preg_match('/^\d{2}:\d{2}$/', (string) $this->schedule_time)
            ? (string) $this->schedule_time
            : '08:00';

        [$hour, $minute] = array_map('intval', explode(':', $targetTime));
        $scheduledToday = $current->copy()->setTime($hour, $minute, 0);

        if ($current->lt($scheduledToday)) {
            return false;
        }

        if ($this->frequency === 'weekly') {
            $targetDow = max(1, min(7, (int) ($this->schedule_day ?: 1)));
            if ((int) $current->dayOfWeekIso !== $targetDow) {
                return false;
            }
        } elseif ($this->frequency === 'monthly') {
            $targetDom = max(1, min(28, (int) ($this->schedule_day ?: 1)));
            if ((int) $current->day !== $targetDom) {
                return false;
            }
        }

        // Evitar doble envío en el mismo día
        if ($this->last_run_at && $this->last_run_at->isSameDay($current)) {
            return false;
        }

        return true;
    }
}
