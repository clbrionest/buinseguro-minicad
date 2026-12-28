<?php

namespace App\Livewire;

use App\Models\AuditLog;
use App\Models\Device;
use App\Models\OperationalEvent;
use App\Models\OperatorShift;
use App\Models\Procedure;
use App\Models\Sector;
use App\Models\SystemCatalogItem;
use Livewire\Attributes\On;
use Livewire\Component;

class ActiveProcedures extends Component
{
    public $search = '';

    public $filterStatus = '';

    public $filterSector = '';

    public bool $onlyHighRelevance = false;

    public function toggleStatusFilter($status)
    {
        $this->filterStatus = ($this->filterStatus === $status) ? '' : $status;
    }

    public function updateDeviceStatus($deviceId, $newStatus)
    {
        $user = auth()->user();
        if ($user && $user->isInspectorOnly()) {
            $assignedIds = $user->assignedDeviceIds();
            if (! in_array((int) $deviceId, $assignedIds, true)) {
                abort(403, 'Solo puedes cambiar el estado del móvil que tienes asignado por turno.');
            }
        }

        $catalogStatuses = SystemCatalogItem::namesFor('device_statuses', [
            'Disponible',
            'En Colación',
            'Punto Fijo',
            'En Mantención',
        ]);

        $normalizedInput = trim(str_replace(' (QAP)', '', (string) $newStatus));
        $normalizedCatalog = array_map(
            fn ($item) => trim(str_replace(' (QAP)', '', (string) $item)),
            $catalogStatuses
        );

        $allowedNormalized = array_unique(array_merge($normalizedCatalog, [
            'Disponible',
            'En Colación',
            'Punto Fijo',
            'En Mantención',
        ]));

        if (! in_array($normalizedInput, $allowedNormalized, true)) {
            return;
        }

        $device = Device::find($deviceId);
        if (! $device) {
            return;
        }

        $oldStatus = $device->operational_status;
        $device->update([
            'operational_status' => $normalizedInput,
        ]);

        if ($oldStatus !== $normalizedInput) {
            AuditLog::record(
                'device.status_changed',
                'Flota',
                "Estado de móvil {$device->name} actualizado de \"{$oldStatus}\" a \"{$normalizedInput}\".",
                $device,
                ['old_status' => $oldStatus, 'new_status' => $normalizedInput]
            );
        }
    }

    // Esta función se ejecuta cada vez que el componente se carga o actualiza
    #[On('procedure-created')]
    public function render()
    {
        $user = auth()->user();
        $isInspectorOnly = $user && $user->isInspectorOnly();
        $assignedDeviceIds = $isInspectorOnly ? $user->assignedDeviceIds() : [];

        // 1. Iniciamos la consulta base (Excluimos Cerrados, Cancelados y Vinculados)
        $baseQuery = Procedure::with(['sector', 'procedureType', 'initialProcedureType', 'device', 'origin'])
            ->withMax('logs', 'created_at')
            ->whereNotIn('status', ['Cerrado', 'Cancelado', 'Vinculado'])
            ->orderBy('created_at', 'desc');

        // 2. Aplicamos el filtro de visibilidad según rol:
        // - Inspector: solo ve los casos asignados a su móvil de turno (no la totalidad de los casos)
        // - Operador: restringido a sus sectores asignados
        if ($isInspectorOnly) {
            $baseQuery->whereIn('device_id', ! empty($assignedDeviceIds) ? $assignedDeviceIds : [-1]);
        } elseif (! $user->hasAnyRole(['Administrador', 'Supervisor'])) {
            $allowedSectors = $user->sectors->pluck('id');
            $baseQuery->whereIn('sector_id', $allowedSectors);
        }

        // 3. Obtenemos todos los activos para calcular KPIs globales sin distorsión por filtro de búsqueda
        $allActive = (clone $baseQuery)->get(['id', 'status']);
        $pendientes = $allActive->where('status', 'Pendiente')->count();
        $enCamino = $allActive->where('status', 'En Camino')->count();
        $enElLugar = $allActive->where('status', 'En el Lugar')->count();
        $derivados = $allActive->where('status', 'Derivado')->count();

        // 4. Aplicamos filtros rápidos de consola (estado, sector, búsqueda libre por Folio, calle, tipo, móvil o PPU)
        if ($this->filterStatus) {
            $baseQuery->where('status', $this->filterStatus);
        }

        if ($this->filterSector) {
            $baseQuery->where('sector_id', $this->filterSector);
        }

        if ($this->onlyHighRelevance) {
            $baseQuery->where('is_high_relevance', true);
        }

        if (trim($this->search) !== '') {
            $term = trim(ltrim($this->search, '#'));
            $baseQuery->where(function ($q) use ($term) {
                $q->where('id', $term)
                    ->orWhere('exact_address', 'like', "%{$term}%")
                    ->orWhere('caller_name', 'like', "%{$term}%")
                    ->orWhere('caller_phone', 'like', "%{$term}%")
                    ->orWhere('metadata', 'like', "%{$term}%")
                    ->orWhereHas('procedureType', fn ($pt) => $pt->where('name', 'like', "%{$term}%"))
                    ->orWhereHas('device', fn ($d) => $d->where('name', 'like', "%{$term}%"));
            });
        }

        $procedures = $baseQuery->get();

        // 5. Cálculo de SLA Promedio del Día (selección acotada para mejor rendimiento)
        $todayCases = Procedure::whereDate('created_at', today())
            ->when($isInspectorOnly, function ($q) use ($assignedDeviceIds) {
                $q->whereIn('device_id', ! empty($assignedDeviceIds) ? $assignedDeviceIds : [-1]);
            })
            ->when(! $isInspectorOnly && ! $user->hasAnyRole(['Administrador', 'Supervisor']), function ($q) use ($user) {
                $q->whereIn('sector_id', $user->sectors->pluck('id'));
            })
            ->get(['id', 'status', 'created_at', 'dispatched_at', 'arrived_at', 'mobile_arrived_at']);

        $dispatchedToday = $todayCases->filter(fn ($p) => ! is_null($p->dispatch_minutes));
        $arrivedToday = $todayCases->filter(fn ($p) => ! is_null($p->arrived_at) && ! is_null($p->arrival_minutes));

        $avgDispatchMinutes = $dispatchedToday->count() > 0
            ? round($dispatchedToday->avg('dispatch_minutes'), 1)
            : null;

        $avgArrivalMinutes = $arrivedToday->count() > 0
            ? round($arrivedToday->avg('arrival_minutes'), 1)
            : null;

        // 6. Consultar si existe un Evento Masivo / Contingencia activa
        $activeEvent = OperationalEvent::withCount([
            'reports',
            'reports as pending_reports_count' => fn ($q) => $q->where('status', 'Pendiente'),
            'reports as in_progress_reports_count' => fn ($q) => $q->where('status', 'En Atención'),
        ])->where('is_active', true)->latest()->first();

        // 7. Monitor de Estado de Flota (No se muestra a los inspectores)
        $fleetDevices = $isInspectorOnly
            ? collect()
            : Device::with(['activePatrolAssignment.sector', 'activePatrolAssignment.crew'])
                ->withCount('activeProcedures')
                ->orderBy('name')
                ->get();

        $sectors = $user->hasAnyRole(['Administrador', 'Supervisor'])
            ? Sector::orderBy('name')->get()
            : $user->sectors()->orderBy('name')->get();

        $activeShift = OperatorShift::with('openedBy')
            ->where('is_active', true)
            ->latest('started_at')
            ->first();

        $lastClosedShift = OperatorShift::with(['openedBy', 'closedBy'])
            ->where('is_active', false)
            ->latest('closed_at')
            ->first();

        return view('livewire.active-procedures', [
            'procedures' => $procedures,
            'pendientes' => $pendientes,
            'enCamino' => $enCamino,
            'enElLugar' => $enElLugar,
            'derivados' => $derivados,
            'avgDispatchMinutes' => $avgDispatchMinutes,
            'avgArrivalMinutes' => $avgArrivalMinutes,
            'activeEvent' => $activeEvent,
            'fleetDevices' => $fleetDevices,
            'sectors' => $sectors,
            'activeShift' => $activeShift,
            'lastClosedShift' => $lastClosedShift,
        ]);
    }
}
