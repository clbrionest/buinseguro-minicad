<?php

namespace App\Livewire;

use App\Mail\ScheduledReportMail;
use App\Models\AuditLog;
use App\Models\Device;
use App\Models\Origin;
use App\Models\ProcedureType;
use App\Models\ScheduledReport;
use App\Models\Sector;
use Illuminate\Support\Facades\Mail;
use Livewire\Component;

class ManageScheduledReports extends Component
{
    public bool $isModalOpen = false;

    public ?int $editingId = null;

    // Definición del reporte
    public string $name = '';

    public string $description = '';

    public string $date_range_preset = 'last_7d';

    // Filtros guardados
    public $filter_sector_id = '';

    public $filter_procedure_type_id = '';

    public $filter_origin_id = '';

    public $filter_status = '';

    public $filter_device_id = '';

    public bool $filter_only_high_relevance = false;

    // Secciones del informe
    public bool $sec_kpis = true;

    public bool $sec_breakdowns = true;

    public bool $sec_procedures_table = true;

    public bool $sec_mask_sensitive = false;

    // Programación y envío automático
    public string $frequency = 'manual';

    public int $schedule_day = 1;

    public string $schedule_time = '08:00';

    public string $recipients_text = '';

    public bool $is_active = true;

    // Catálogos
    public $sectors;

    public $procedureTypes;

    public $origins;

    public $devices;

    public function mount(): void
    {
        abort_unless(auth()->user()?->hasAnyRole(['Administrador', 'Supervisor']), 403);

        $this->sectors = Sector::orderBy('name')->get();
        $this->procedureTypes = ProcedureType::orderBy('name')->get();
        $this->origins = Origin::orderBy('name')->get();
        $this->devices = Device::orderBy('name')->get();
    }

    public function openCreateModal(): void
    {
        $this->resetForm();
        $this->isModalOpen = true;
    }

    public function openEditModal(int $id): void
    {
        $report = ScheduledReport::findOrFail($id);
        $filters = is_array($report->filters) ? $report->filters : [];
        $sections = is_array($report->sections) ? $report->sections : [];

        $this->editingId = $report->id;
        $this->name = $report->name;
        $this->description = (string) ($report->description ?? '');
        $this->date_range_preset = $report->date_range_preset ?: 'last_7d';

        $this->filter_sector_id = $filters['sector_id'] ?? '';
        $this->filter_procedure_type_id = $filters['procedure_type_id'] ?? '';
        $this->filter_origin_id = $filters['origin_id'] ?? '';
        $this->filter_status = $filters['status'] ?? '';
        $this->filter_device_id = $filters['device_id'] ?? '';
        $this->filter_only_high_relevance = (bool) ($filters['only_high_relevance'] ?? false);

        $this->sec_kpis = (bool) ($sections['kpis'] ?? true);
        $this->sec_breakdowns = (bool) ($sections['breakdowns'] ?? true);
        $this->sec_procedures_table = (bool) ($sections['procedures_table'] ?? true);
        $this->sec_mask_sensitive = (bool) ($sections['mask_sensitive'] ?? false);

        $this->frequency = $report->frequency ?: 'manual';
        $this->schedule_day = (int) ($report->schedule_day ?: 1);
        $this->schedule_time = $report->schedule_time ?: '08:00';
        $this->recipients_text = implode(', ', is_array($report->recipients) ? $report->recipients : []);
        $this->is_active = (bool) $report->is_active;

        $this->resetValidation();
        $this->isModalOpen = true;
    }

    public function closeModal(): void
    {
        $this->isModalOpen = false;
        $this->resetForm();
    }

    protected function resetForm(): void
    {
        $this->reset([
            'editingId',
            'name',
            'description',
            'filter_sector_id',
            'filter_procedure_type_id',
            'filter_origin_id',
            'filter_status',
            'filter_device_id',
            'filter_only_high_relevance',
            'recipients_text',
        ]);
        $this->date_range_preset = 'last_7d';
        $this->sec_kpis = true;
        $this->sec_breakdowns = true;
        $this->sec_procedures_table = true;
        $this->sec_mask_sensitive = false;
        $this->frequency = 'manual';
        $this->schedule_day = 1;
        $this->schedule_time = '08:00';
        $this->is_active = true;
        $this->resetValidation();
    }

    public function save(): void
    {
        abort_unless(auth()->user()?->hasAnyRole(['Administrador', 'Supervisor']), 403);

        $this->validate([
            'name' => 'required|string|max:150',
            'description' => 'nullable|string|max:300',
            'date_range_preset' => 'required|in:last_24h,last_7d,last_30d,this_month,last_month',
            'frequency' => 'required|in:manual,daily,weekly,monthly',
            'schedule_day' => 'nullable|integer|min:1|max:28',
            'schedule_time' => ['required', 'regex:/^\d{2}:\d{2}$/'],
        ], [
            'name.required' => 'Ingrese un nombre para el reporte.',
        ]);

        $rawEmails = preg_split('/[\s,;]+/', trim($this->recipients_text)) ?: [];
        $validEmails = array_values(array_unique(array_filter(
            $rawEmails,
            fn ($email) => $email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)
        )));

        if ($this->frequency !== 'manual' && empty($validEmails)) {
            $this->addError('recipients_text', 'Ingrese al menos un correo válido para envíos automáticos.');

            return;
        }

        $payload = [
            'name' => trim($this->name),
            'description' => trim($this->description) ?: null,
            'date_range_preset' => $this->date_range_preset,
            'filters' => array_filter([
                'sector_id' => $this->filter_sector_id ?: null,
                'procedure_type_id' => $this->filter_procedure_type_id ?: null,
                'origin_id' => $this->filter_origin_id ?: null,
                'status' => $this->filter_status ?: null,
                'device_id' => $this->filter_device_id ?: null,
                'only_high_relevance' => $this->filter_only_high_relevance ? true : null,
            ], fn ($v) => ! is_null($v)),
            'sections' => [
                'kpis' => $this->sec_kpis,
                'breakdowns' => $this->sec_breakdowns,
                'procedures_table' => $this->sec_procedures_table,
                'mask_sensitive' => $this->sec_mask_sensitive,
            ],
            'frequency' => $this->frequency,
            'schedule_day' => in_array($this->frequency, ['weekly', 'monthly'], true) ? $this->schedule_day : null,
            'schedule_time' => $this->schedule_time,
            'recipients' => $validEmails,
            'is_active' => $this->is_active,
        ];

        if ($this->editingId) {
            $report = ScheduledReport::findOrFail($this->editingId);
            $report->update($payload);
            $actionLabel = 'actualizado';
        } else {
            $payload['created_by_user_id'] = auth()->id();
            $report = ScheduledReport::create($payload);
            $actionLabel = 'creado';
        }

        AuditLog::record(
            'scheduled_report.saved',
            'Reportes Programados',
            "Reporte programado '{$report->name}' {$actionLabel} (Frecuencia: {$report->frequency}).",
            $report,
            ['frequency' => $report->frequency, 'recipients_count' => count($validEmails)]
        );

        $this->closeModal();
        session()->flash('message', "Reporte '{$report->name}' {$actionLabel} correctamente.");
    }

    public function toggleActive(int $id): void
    {
        abort_unless(auth()->user()?->hasAnyRole(['Administrador', 'Supervisor']), 403);

        $report = ScheduledReport::findOrFail($id);
        $report->update(['is_active' => ! $report->is_active]);
    }

    public function runNow(int $id): void
    {
        abort_unless(auth()->user()?->hasAnyRole(['Administrador', 'Supervisor']), 403);

        $report = ScheduledReport::findOrFail($id);
        $recipients = array_values(array_filter(
            is_array($report->recipients) ? $report->recipients : [],
            fn ($email) => filter_var($email, FILTER_VALIDATE_EMAIL)
        ));

        if (empty($recipients)) {
            session()->flash('error', 'Este reporte no tiene destinatarios de correo configurados.');

            return;
        }

        $data = $report->compileReportData();
        Mail::to($recipients)->send(new ScheduledReportMail($report, $data));

        $report->update([
            'last_run_at' => now(),
            'last_status' => 'Enviado manual ('.count($recipients).' dest.)',
        ]);

        AuditLog::record(
            'scheduled_report.sent',
            'Reportes Programados',
            "Envío manual inmediato del reporte '{$report->name}' a ".count($recipients).' destinatario(s).',
            $report,
            ['recipients_count' => count($recipients), 'manual' => true]
        );

        session()->flash('message', "Reporte '{$report->name}' enviado a ".count($recipients).' destinatario(s).');
    }

    public function deleteReport(int $id): void
    {
        abort_unless(auth()->user()?->hasAnyRole(['Administrador', 'Supervisor']), 403);

        $report = ScheduledReport::findOrFail($id);
        $name = $report->name;
        $report->delete();

        AuditLog::record(
            'scheduled_report.deleted',
            'Reportes Programados',
            "Reporte programado '{$name}' eliminado.",
            null,
            ['report_name' => $name]
        );

        session()->flash('message', "Reporte '{$name}' eliminado.");
    }

    public function render()
    {
        return view('livewire.manage-scheduled-reports', [
            'reports' => ScheduledReport::with('createdBy')->orderByDesc('updated_at')->get(),
            'presetLabels' => ScheduledReport::PRESET_LABELS,
            'frequencyLabels' => ScheduledReport::FREQUENCY_LABELS,
        ])->layout('layouts.app');
    }
}
