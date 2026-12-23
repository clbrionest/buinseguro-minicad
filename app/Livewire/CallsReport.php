<?php

namespace App\Livewire;

use App\Models\AuditLog;
use App\Models\Call;
use App\Models\Procedure;
use App\Models\ProcedureLog;
use App\Models\SystemCatalogItem;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class CallsReport extends Component
{
    use WithPagination;

    public $search = '';

    #[Url(as: 'estado')]
    public $filterStatus = '';

    public string $startDate = '';

    public string $endDate = '';

    public string $filterClassification = '';

    // Variables para el Modal de Tipificación
    public $isClassifyModalOpen = false;

    public $selectedCallId = null;

    public $classification = '';

    public $notes = '';

    public bool $showTemplatePicker = false;

    // Variables para el Modal de Lectura de Nota de Tipificación
    public $isNoteModalOpen = false;

    public $selectedCallForNote = null;

    // Variables para el Modal de Vinculación a Caso Existente
    public $isLinkModalOpen = false;

    public $selectedCallForLinkingId = null;

    public $selectedCallForLinking = null;

    public $procedureSearch = '';

    public $linkNote = '';

    public $showClosedProceduresInLink = false;

    public function mount(): void
    {
        abort_unless(auth()->user()?->hasAnyRole(['Administrador', 'Supervisor', 'Operador']), 403);
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingFilterStatus(): void
    {
        $this->resetPage();
    }

    public function updatingStartDate(): void
    {
        $this->resetPage();
    }

    public function updatingEndDate(): void
    {
        $this->resetPage();
    }

    public function updatingFilterClassification(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'filterStatus', 'startDate', 'endDate', 'filterClassification']);
        $this->resetPage();
    }

    public function updatingProcedureSearch(): void
    {
        // Se mantiene en la búsqueda del modal
    }

    #[On('procedure-created')]
    public function handleProcedureCreated(): void
    {
        $this->resetPage();
    }

    // Modal de Tipificación
    public function openClassifyModal(int $id): void
    {
        $call = Call::findOrFail($id);
        $this->selectedCallId = $call->id;
        $this->classification = $call->classification ?? '';
        $this->notes = $call->notes ?? '';
        $this->showTemplatePicker = false;
        $this->resetValidation(['classification', 'notes']);
        $this->isClassifyModalOpen = true;
    }

    public function closeClassifyModal(): void
    {
        $this->isClassifyModalOpen = false;
        $this->reset(['selectedCallId', 'classification', 'notes', 'showTemplatePicker']);
        $this->resetValidation(['classification', 'notes']);
    }

    public function isClassificationWithoutAudio(?string $classification = null): bool
    {
        $value = mb_strtolower(trim((string) ($classification ?? $this->classification)));

        return str_contains($value, 'sin audio');
    }

    public function applyCallNoteTemplate(string $templateId): void
    {
        $templates = SystemCatalogItem::callNoteTemplates();
        $selected = collect($templates)->firstWhere('id', $templateId);

        if (! $selected) {
            return;
        }

        $this->notes = $selected['body'];

        if (trim((string) $this->classification) === '' && ! empty($selected['default_classification'])) {
            $this->classification = $selected['default_classification'];
        }

        $this->showTemplatePicker = false;
        $this->resetValidation(['notes', 'classification']);
    }

    // Modal de Lectura Rápida de Detalle / Nota de Tipificación
    public function openNoteModal(int $id): void
    {
        $this->selectedCallForNote = Call::findOrFail($id);
        $this->isNoteModalOpen = true;
    }

    public function closeNoteModal(): void
    {
        $this->isNoteModalOpen = false;
        $this->selectedCallForNote = null;
    }

    public function editClassificationFromNoteModal(): void
    {
        if (! $this->selectedCallForNote) {
            return;
        }

        $callId = (int) $this->selectedCallForNote->id;
        $this->closeNoteModal();
        $this->openClassifyModal($callId);
    }

    public function saveClassification(): void
    {
        $isWithoutAudio = $this->isClassificationWithoutAudio();

        $this->validate([
            'classification' => 'required|string',
            'notes' => ($isWithoutAudio ? 'nullable' : 'required|min:3').'|string|max:500',
        ], [
            'classification.required' => 'Seleccione un motivo o clasificación para el llamado.',
            'notes.required' => 'La descripción del llamado es obligatoria (solo es opcional para "Llamada sin Audio").',
            'notes.min' => 'La descripción del llamado debe tener al menos 3 caracteres.',
        ]);

        if ($this->selectedCallId) {
            $call = Call::findOrFail($this->selectedCallId);
            $call->update([
                'classification' => $this->classification,
                'notes' => trim((string) $this->notes) !== '' ? trim((string) $this->notes) : null,
            ]);

            AuditLog::record(
                'call.classified',
                'Telefonía PBX',
                "Llamada #{$call->id} clasificada como '{$this->classification}'.",
                $call,
                ['classification' => $this->classification, 'notes' => $call->notes]
            );
        }

        $this->closeClassifyModal();
        $this->dispatch('unattended-calls-updated');
        session()->flash('message', 'Llamada tipificada correctamente.');
    }

    // Modal de Vinculación a Caso Existente
    public function openLinkModal(int $id): void
    {
        $call = Call::findOrFail($id);
        $this->selectedCallForLinkingId = $call->id;
        $this->selectedCallForLinking = $call;
        $this->procedureSearch = '';
        $this->linkNote = '';
        $this->showClosedProceduresInLink = false;
        $this->resetValidation(['linkNote', 'procedureSearch']);
        $this->isLinkModalOpen = true;
    }

    public function closeLinkModal(): void
    {
        $this->isLinkModalOpen = false;
        $this->reset([
            'selectedCallForLinkingId',
            'selectedCallForLinking',
            'procedureSearch',
            'linkNote',
            'showClosedProceduresInLink',
        ]);
    }

    public function linkCallToProcedure(int $procedureId): void
    {
        $this->validate([
            'linkNote' => 'nullable|string|max:500',
        ]);

        $call = Call::findOrFail($this->selectedCallForLinkingId);
        $procedure = Procedure::with(['sector', 'procedureType'])->findOrFail($procedureId);

        if ($procedure->parent_id) {
            $this->addError('procedureSearch', "El Caso #{$procedure->id} es un anexo cerrado. Vincula la llamada directamente al Caso Principal #{$procedure->parent_id}.");

            return;
        }

        $call->update([
            'procedure_id' => $procedure->id,
            'classification' => null,
        ]);

        // Si el procedimiento aún no tenía grabación vinculada, asignamos esta llamada
        if (empty($procedure->call_id)) {
            $procedure->update([
                'call_id' => $call->id,
            ]);
        }

        $noteText = trim((string) $this->linkNote);
        $logDescription = "Se vinculó llamada telefónica #{$call->id} (Origen: {$call->caller_id}, Anexo: {$call->extension}) al procedimiento.";
        if ($noteText !== '') {
            $logDescription .= " Nota: {$noteText}";
        }

        ProcedureLog::create([
            'procedure_id' => $procedure->id,
            'user_id' => auth()->id(),
            'action_type' => 'Llamada Vinculada',
            'description' => $logDescription,
        ]);

        AuditLog::record(
            'call.linked_to_procedure',
            'Telefonía PBX',
            "Llamada #{$call->id} ({$call->caller_id}) vinculada manualmente al Caso Folio #{$procedure->id}.",
            $call,
            array_filter([
                'procedure_id' => $procedure->id,
                'call_id' => $call->id,
                'caller_id' => $call->caller_id,
                'note' => $noteText !== '' ? $noteText : null,
            ], fn ($v) => ! is_null($v))
        );

        $this->closeLinkModal();
        $this->dispatch('unattended-calls-updated');
        session()->flash('message', "Llamada #{$call->id} vinculada exitosamente al Caso #{$procedure->id}.");
    }

    public function unlinkCall(int $callId): void
    {
        $call = Call::findOrFail($callId);
        $procedureId = $call->procedure_id;

        $call->update([
            'procedure_id' => null,
        ]);

        if ($procedureId) {
            $procedure = Procedure::find($procedureId);
            if ($procedure && (int) $procedure->call_id === (int) $call->id) {
                $procedure->update([
                    'call_id' => null,
                ]);
            }

            ProcedureLog::create([
                'procedure_id' => $procedureId,
                'user_id' => auth()->id(),
                'action_type' => 'Llamada Desvinculada',
                'description' => "Se desvinculó la llamada telefónica #{$call->id} (Origen: {$call->caller_id}) del procedimiento.",
            ]);

            AuditLog::record(
                'call.unlinked_from_procedure',
                'Telefonía PBX',
                "Llamada #{$call->id} desvinculada del Caso Folio #{$procedureId}.",
                $call,
                ['procedure_id' => $procedureId, 'call_id' => $call->id]
            );
        }

        $this->dispatch('unattended-calls-updated');
        session()->flash('message', "Llamada #{$call->id} desvinculada del caso.");
    }

    public function render()
    {
        $callsQuery = Call::with('procedure')
            ->when(trim((string) $this->search) !== '', function ($query) {
                $term = trim((string) $this->search);
                $query->where(function ($sub) use ($term) {
                    $sub->where('caller_id', 'like', "%{$term}%")
                        ->orWhere('extension', 'like', "%{$term}%")
                        ->orWhere('notes', 'like', "%{$term}%");
                });
            })
            ->when($this->startDate !== '', fn ($q) => $q->whereDate('created_at', '>=', $this->startDate))
            ->when($this->endDate !== '', fn ($q) => $q->whereDate('created_at', '<=', $this->endDate))
            ->when($this->filterClassification !== '', fn ($q) => $q->where('classification', $this->filterClassification));

        if ($this->filterStatus === 'linked') {
            $callsQuery->whereNotNull('procedure_id');
        } elseif ($this->filterStatus === 'unlinked') {
            $callsQuery->whereNull('procedure_id');
        } elseif ($this->filterStatus === 'unattended') {
            $callsQuery->whereNull('procedure_id')->whereNull('classification');
        }

        $calls = $callsQuery->orderBy('created_at', 'desc')->paginate(15);

        $callClassifications = SystemCatalogItem::namesFor('call_classifications', [
            'Información General',
            'Pitanza / Broma',
            'Llamada Cortada',
            'Llamada sin Audio',
            'Número Equivocado',
            'Derivado a otra Institución',
            'Otro',
        ]);

        // Mapa de estilo (color e ícono) por nombre de tipificación (incluye soft-deleted para historial)
        $classificationStyles = SystemCatalogItem::withTrashed()
            ->where('catalog_group', 'call_classifications')
            ->get()
            ->mapWithKeys(fn (SystemCatalogItem $item) => [
                $item->name => [
                    'badge' => $item->badge_classes,
                    'icon' => $item->icon ?: 'fa-tag',
                    'color' => $item->color ?: 'blue',
                ],
            ])
            ->toArray();

        // Asegurar que "Llamada sin Audio" esté disponible incluso si el catálogo base aún no la tenía
        $hasSinAudio = collect($callClassifications)->contains(
            fn (string $label) => str_contains(mb_strtolower($label), 'sin audio')
        );
        if (! $hasSinAudio) {
            $callClassifications[] = 'Llamada sin Audio';
        }
        if (! isset($classificationStyles['Llamada sin Audio'])) {
            $classificationStyles['Llamada sin Audio'] = [
                'badge' => 'bg-slate-100 text-slate-800 border-slate-300',
                'icon' => 'fa-volume-xmark',
                'color' => 'gray',
            ];
        }

        $callNoteTemplates = SystemCatalogItem::callNoteTemplates();

        // Consulta de casos candidatos para el modal de vinculación (excluye anexos hijos)
        $availableProcedures = collect();
        if ($this->isLinkModalOpen && $this->selectedCallForLinking) {
            $term = trim($this->procedureSearch);
            $includeClosed = (bool) $this->showClosedProceduresInLink || ($term !== '' && is_numeric($term));

            $procQuery = Procedure::with(['procedureType', 'sector'])
                ->whereNull('parent_id')
                ->when(! $includeClosed, fn ($q) => $q->where('status', '!=', 'Cerrado'))
                ->orderByRaw("CASE WHEN status = 'Cerrado' THEN 1 ELSE 0 END ASC")
                ->orderBy('created_at', 'desc');

            if ($term !== '') {
                $procQuery->where(function ($q) use ($term) {
                    if (is_numeric($term)) {
                        $q->where('id', (int) $term)
                            ->orWhere('caller_phone', 'like', "%{$term}%");
                    } else {
                        $q->where('exact_address', 'like', "%{$term}%")
                            ->orWhere('caller_name', 'like', "%{$term}%")
                            ->orWhere('caller_phone', 'like', "%{$term}%")
                            ->orWhereHas('procedureType', fn ($sub) => $sub->where('name', 'like', "%{$term}%"))
                            ->orWhereHas('sector', fn ($sub) => $sub->where('name', 'like', "%{$term}%"));
                    }
                });
                $availableProcedures = $procQuery->take(20)->get();
            } else {
                // Sugerencias: primero casos con el mismo teléfono normalizado (últimos 8 dígitos)
                $phoneSuffix = Procedure::normalizePhoneSuffix($this->selectedCallForLinking->caller_id);
                if ($phoneSuffix !== '') {
                    $sameCaller = (clone $procQuery)
                        ->where('caller_phone', 'like', "%{$phoneSuffix}")
                        ->take(5)
                        ->get();

                    $sameCallerIds = $sameCaller->pluck('id')->toArray();

                    $otherRecent = (clone $procQuery)
                        ->when(! empty($sameCallerIds), fn ($q) => $q->whereNotIn('id', $sameCallerIds))
                        ->take(10)
                        ->get();

                    $availableProcedures = $sameCaller->concat($otherRecent);
                } else {
                    $availableProcedures = $procQuery->take(15)->get();
                }
            }
        }

        return view('livewire.calls-report', [
            'calls' => $calls,
            'callClassifications' => $callClassifications,
            'classificationStyles' => $classificationStyles,
            'callNoteTemplates' => $callNoteTemplates,
            'availableProcedures' => $availableProcedures,
        ])->layout('layouts.app');
    }
}
