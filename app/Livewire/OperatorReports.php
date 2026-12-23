<?php

namespace App\Livewire;

use App\Exports\ProceduresExport;
use App\Models\AuditLog;
use App\Models\Call;
use App\Models\OperatorShift;
use App\Models\Procedure;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;

class OperatorReports extends Component
{
    use WithPagination;

    public string $activeTab = 'procedures'; // procedures | calls

    public string $startDate = '';

    public string $endDate = '';

    public string $statusFilter = '';

    public string $search = '';

    /** @var array<int, int|string> */
    public array $selectedProcedureIds = [];

    public function mount(): void
    {
        abort_unless(auth()->user()?->hasAnyRole(['Administrador', 'Supervisor', 'Operador']), 403);

        $this->startDate = Carbon::now()->subDays(15)->format('Y-m-d');
        $this->endDate = Carbon::now()->format('Y-m-d');
    }

    public function updatingStartDate(): void
    {
        $this->resetPage('proceduresPage');
        $this->resetPage('callsPage');
        $this->selectedProcedureIds = [];
    }

    public function updatingEndDate(): void
    {
        $this->resetPage('proceduresPage');
        $this->resetPage('callsPage');
        $this->selectedProcedureIds = [];
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage('proceduresPage');
        $this->selectedProcedureIds = [];
    }

    public function updatingSearch(): void
    {
        $this->resetPage('proceduresPage');
        $this->resetPage('callsPage');
    }

    public function selectAllFilteredProcedures(): void
    {
        $ids = $this->baseProceduresQuery()
            ->orderBy('created_at', 'desc')
            ->limit(50)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->toArray();

        $this->selectedProcedureIds = $ids;
    }

    public function clearSelection(): void
    {
        $this->selectedProcedureIds = [];
    }

    public function applyCurrentShiftFilter(): void
    {
        $activeShift = OperatorShift::where('is_active', true)->latest('started_at')->first();

        if ($activeShift && $activeShift->started_at) {
            $this->startDate = $activeShift->started_at->format('Y-m-d');
            $this->endDate = Carbon::now()->format('Y-m-d');
        } else {
            $this->startDate = Carbon::now()->format('Y-m-d');
            $this->endDate = Carbon::now()->format('Y-m-d');
        }

        $this->selectedProcedureIds = [];
        $this->resetPage('proceduresPage');
        $this->resetPage('callsPage');
    }

    public function exportMyCasesToExcel()
    {
        abort_unless(auth()->user()?->hasAnyRole(['Administrador', 'Supervisor', 'Operador']), 403);

        $fileName = 'Mis_Gestiones_'.now()->format('Y-m-d_H-i').'.xlsx';

        AuditLog::record(
            'procedure.export',
            'Reportes',
            "Exportación Excel de gestiones propias ({$this->startDate} a {$this->endDate}).",
            null,
            ['format' => 'operator_xlsx', 'start_date' => $this->startDate, 'end_date' => $this->endDate]
        );

        return Excel::download(new ProceduresExport(
            $this->startDate,
            $this->endDate,
            null,
            null,
            null,
            $this->statusFilter ?: null,
            Auth::id()
        ), $fileName);
    }

    public function getSelectedBatchPdfUrlProperty(): ?string
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $this->selectedProcedureIds))));
        if (empty($ids)) {
            return null;
        }

        return route('procedures.print-batch', [
            'ids' => implode(',', $ids),
            'from' => $this->startDate,
            'to' => $this->endDate,
        ]);
    }

    protected function baseProceduresQuery()
    {
        $userId = (int) Auth::id();
        $term = trim($this->search);

        return Procedure::with(['sector', 'procedureType', 'device'])
            ->withCount(['logs', 'evidences'])
            ->where(function ($q) use ($userId) {
                $q->where('user_id', $userId)
                    ->orWhereHas('logs', fn ($logQ) => $logQ->where('user_id', $userId))
                    ->orWhereHas('evidences', fn ($evQ) => $evQ->where('user_id', $userId));
            })
            ->when($this->startDate !== '', fn ($q) => $q->whereDate('created_at', '>=', $this->startDate))
            ->when($this->endDate !== '', fn ($q) => $q->whereDate('created_at', '<=', $this->endDate))
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->when($term !== '', function ($q) use ($term) {
                $q->where(function ($sub) use ($term) {
                    if (is_numeric($term)) {
                        $sub->where('id', (int) $term)
                            ->orWhere('caller_phone', 'like', "%{$term}%");
                    } else {
                        $sub->where('exact_address', 'like', "%{$term}%")
                            ->orWhere('caller_name', 'like', "%{$term}%")
                            ->orWhereHas('procedureType', fn ($pt) => $pt->where('name', 'like', "%{$term}%"))
                            ->orWhereHas('sector', fn ($s) => $s->where('name', 'like', "%{$term}%"));
                    }
                });
            });
    }

    protected function baseCallsQuery()
    {
        $user = Auth::user();
        $userId = (int) $user->id;
        $extension = trim((string) ($user->extension ?? ''));
        $term = trim($this->search);

        return Call::with('procedure')
            ->where(function ($q) use ($userId, $extension) {
                if ($extension !== '') {
                    $q->where('extension', $extension)
                        ->orWhereHas('procedure', fn ($p) => $p->where('user_id', $userId));
                } else {
                    $q->whereHas('procedure', fn ($p) => $p->where('user_id', $userId));
                }
            })
            ->when($this->startDate !== '', fn ($q) => $q->whereDate('created_at', '>=', $this->startDate))
            ->when($this->endDate !== '', fn ($q) => $q->whereDate('created_at', '<=', $this->endDate))
            ->when($term !== '', function ($q) use ($term) {
                $q->where(function ($sub) use ($term) {
                    $sub->where('caller_id', 'like', "%{$term}%")
                        ->orWhere('classification', 'like', "%{$term}%")
                        ->orWhere('notes', 'like', "%{$term}%");
                });
            });
    }

    public function render()
    {
        $proceduresBase = $this->baseProceduresQuery();
        $totalMyProcedures = (clone $proceduresBase)->count();
        $closedMyProcedures = (clone $proceduresBase)->where('status', 'Cerrado')->count();
        $procedures = (clone $proceduresBase)
            ->orderBy('created_at', 'desc')
            ->paginate(15, ['*'], 'proceduresPage');

        $callsBase = $this->baseCallsQuery();
        $totalMyCalls = (clone $callsBase)->count();
        $linkedMyCalls = (clone $callsBase)->whereNotNull('procedure_id')->count();
        $myCallsByClassification = (clone $callsBase)
            ->whereNotNull('classification')
            ->selectRaw('classification, count(*) as total')
            ->groupBy('classification')
            ->orderByDesc('total')
            ->limit(6)
            ->get();
        $calls = (clone $callsBase)
            ->orderBy('created_at', 'desc')
            ->paginate(15, ['*'], 'callsPage');

        $activeShift = OperatorShift::where('is_active', true)->latest('started_at')->first();

        return view('livewire.operator-reports', [
            'procedures' => $procedures,
            'calls' => $calls,
            'totalMyProcedures' => $totalMyProcedures,
            'closedMyProcedures' => $closedMyProcedures,
            'totalMyCalls' => $totalMyCalls,
            'linkedMyCalls' => $linkedMyCalls,
            'myCallsByClassification' => $myCallsByClassification,
            'activeShift' => $activeShift,
        ])->layout('layouts.app');
    }
}
