<?php

namespace App\Exports;

use App\Models\Procedure;
use App\Services\ProcedureSearchIndexService;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class ProceduresExport implements FromQuery, WithHeadings, WithMapping
{
    use Exportable;

    public $startDate;

    public $endDate;

    public $sector_id;

    public $procedure_type_id;

    public $device_id;

    public $status_filter;

    public $user_id;

    public bool $onlyHighRelevance = false;

    public ?string $search = null;

    public $origin_id = null;

    public ?string $derivedTo = null;

    public ?string $closureResolution = null;

    public function __construct(
        $startDate,
        $endDate,
        $sector_id = null,
        $procedure_type_id = null,
        $device_id = null,
        $status_filter = null,
        $user_id = null,
        bool $onlyHighRelevance = false,
        ?string $search = null,
        $origin_id = null,
        ?string $derivedTo = null,
        ?string $closureResolution = null
    ) {
        $this->startDate = $startDate;
        $this->endDate = $endDate;
        $this->sector_id = $sector_id;
        $this->procedure_type_id = $procedure_type_id;
        $this->device_id = $device_id;
        $this->status_filter = $status_filter;
        $this->user_id = $user_id;
        $this->onlyHighRelevance = $onlyHighRelevance;
        $this->search = $search;
        $this->origin_id = $origin_id;
        $this->derivedTo = $derivedTo;
        $this->closureResolution = $closureResolution;
    }

    public function query()
    {
        $query = Procedure::query()
            ->with(['sector', 'procedureType', 'initialProcedureType', 'device', 'user', 'origin', 'patrolAssignment.crew', 'logs'])
            ->withCount(['logs', 'evidences'])
            ->when($this->startDate, fn ($q) => $q->whereDate('procedures.created_at', '>=', $this->startDate))
            ->when($this->endDate, fn ($q) => $q->whereDate('procedures.created_at', '<=', $this->endDate))
            ->when($this->sector_id, fn ($q) => $q->where('procedures.sector_id', $this->sector_id))
            ->when($this->procedure_type_id, fn ($q) => $q->where('procedures.procedure_type_id', $this->procedure_type_id))
            ->when($this->origin_id, fn ($q) => $q->where('procedures.origin_id', $this->origin_id))
            ->when($this->device_id, fn ($q) => $q->where('procedures.device_id', $this->device_id))
            ->when($this->status_filter, fn ($q) => $q->where('procedures.status', $this->status_filter))
            ->when($this->user_id, fn ($q) => $q->where('procedures.user_id', $this->user_id))
            ->when($this->onlyHighRelevance, fn ($q) => $q->where('procedures.is_high_relevance', true))
            ->when($this->derivedTo, fn ($q) => $q->where('procedures.metadata->_derived_to', $this->derivedTo))
            ->when($this->closureResolution, fn ($q) => $q->where('procedures.metadata->_closure_resolution', $this->closureResolution))
            ->orderBy('procedures.created_at', 'desc');

        if ($this->search && trim($this->search) !== '') {
            ProcedureSearchIndexService::applySearchToQuery($query, $this->search);
        }

        return $query;
    }

    public function headings(): array
    {
        return [
            'ID Caso',
            'Fecha y Hora Inicio',
            'Fecha y Hora Cierre',
            'Sector',
            'Dirección',
            'Categoría Inicial (Llamado)',
            'Categoría Operativa Final',
            'Antecedentes / Metadatos',
            'Origen',
            'Solicitante',
            'Teléfono Solicitante',
            'Móvil Asignado',
            'Tripulación (Inspectores)',
            'Estado Final',
            'Alta Relevancia',
            'Derivado a Organismo',
            'Resolución de Cierre',
            'SLA Despacho (min)',
            'SLA Arribo al Lugar (min)',
            'Distancia GPS Móvil (m)',
            'Actuaciones en Bitácora',
            'Resumen Bitácora',
            'Evidencias Adjuntas',
            'Operador / Registrado Por',
        ];
    }

    public function map($procedure): array
    {
        $crewText = 'Sin tripulación registrada';

        if ($procedure->patrolAssignment && $procedure->patrolAssignment->crew->count() > 0) {
            $crewMembers = [];
            foreach ($procedure->patrolAssignment->crew as $inspector) {
                $crewMembers[] = $inspector->name.' ('.$inspector->pivot->role.')';
            }
            $crewText = implode(', ', $crewMembers);
        }

        $metaText = collect($procedure->formatted_metadata)
            ->map(fn ($m) => "{$m['label']}: {$m['value']}")
            ->join(' | ') ?: 'S/A';

        $logsSummary = $procedure->logs
            ->map(fn ($l) => '['.($l->action_type ?: 'Novedad').'] '.Str::limit((string) $l->description, 160))
            ->implode(' || ') ?: 'Sin actuaciones';

        return [
            $procedure->id,
            $procedure->created_at?->format('d/m/Y H:i:s'),
            $procedure->closed_at ? $procedure->closed_at->format('d/m/Y H:i:s') : 'En curso',
            $procedure->sector->name ?? 'N/A',
            $procedure->exact_address,
            $procedure->initialProcedureType->name ?? ($procedure->procedureType->name ?? 'N/A'),
            $procedure->procedureType->name ?? 'N/A',
            $metaText,
            $procedure->origin->name ?? 'N/A',
            $procedure->caller_name ?: 'Anónimo',
            $procedure->caller_phone ?: 'S/T',
            $procedure->device->name ?? 'Sin asignar',
            $crewText,
            $procedure->status,
            $procedure->is_high_relevance ? 'Sí' : 'No',
            $procedure->derived_to ?: 'N/A',
            $procedure->closure_resolution ?: 'N/A',
            $procedure->dispatched_at ? $procedure->dispatch_minutes : 'N/A',
            $procedure->arrived_at ? $procedure->arrival_minutes : 'N/A',
            ! is_null($procedure->mobile_arrival_distance) ? $procedure->mobile_arrival_distance : 'N/A',
            $procedure->logs_count ?? 0,
            Str::limit($logsSummary, 1000),
            $procedure->evidences_count ?? 0,
            $procedure->user->name ?? 'Sistema',
        ];
    }
}
