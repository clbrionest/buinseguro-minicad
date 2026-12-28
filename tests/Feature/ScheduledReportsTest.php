<?php

namespace Tests\Feature;

use App\Livewire\ManageScheduledReports;
use App\Mail\ScheduledReportMail;
use App\Models\Origin;
use App\Models\Procedure;
use App\Models\ProcedureType;
use App\Models\ScheduledReport;
use App\Models\Sector;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ScheduledReportsTest extends TestCase
{
    use RefreshDatabase;

    protected Sector $sector;

    protected Origin $origin;

    protected ProcedureType $type;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['Administrador', 'Supervisor', 'Operador', 'Inspector'] as $roleName) {
            Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
        }

        $this->sector = Sector::create(['name' => 'Buin Centro']);
        $this->origin = Origin::create(['name' => 'WhatsApp Vecinal']);
        $this->type = ProcedureType::create(['name' => 'Robo en Lugar Habitado']);
    }

    public function test_only_admin_and_supervisor_can_access_scheduled_reports(): void
    {
        $operator = User::factory()->create();
        $operator->assignRole('Operador');

        $inspector = User::factory()->create();
        $inspector->assignRole('Inspector');

        $supervisor = User::factory()->create();
        $supervisor->assignRole('Supervisor');

        $this->actingAs($operator)->get(route('reports.scheduled'))->assertForbidden();
        $this->actingAs($inspector)->get(route('reports.scheduled'))->assertForbidden();
        $this->actingAs($supervisor)->get(route('reports.scheduled'))->assertOk();
    }

    public function test_supervisor_can_model_preview_and_automate_scheduled_report(): void
    {
        Mail::fake();
        Carbon::setTestNow(Carbon::create(2026, 12, 28, 9, 0, 0));

        try {
            $supervisor = User::factory()->create();
            $supervisor->assignRole('Supervisor');

            Procedure::create([
                'user_id' => $supervisor->id,
                'origin_id' => $this->origin->id,
                'sector_id' => $this->sector->id,
                'procedure_type_id' => $this->type->id,
                'initial_procedure_type_id' => $this->type->id,
                'exact_address' => 'Balmaceda 777 (Relevante)',
                'status' => 'Cerrado',
                'is_high_relevance' => true,
            ]);

            Procedure::create([
                'user_id' => $supervisor->id,
                'origin_id' => $this->origin->id,
                'sector_id' => $this->sector->id,
                'procedure_type_id' => $this->type->id,
                'initial_procedure_type_id' => $this->type->id,
                'exact_address' => 'Calle Normal 111',
                'status' => 'Cerrado',
                'is_high_relevance' => false,
            ]);

            // 1. Crear reporte programado diario filtrado por Alta Relevancia
            Livewire::actingAs($supervisor)
                ->test(ManageScheduledReports::class)
                ->call('openCreateModal')
                ->set('name', 'Boletín Diario Alta Relevancia')
                ->set('date_range_preset', 'last_7d')
                ->set('filter_only_high_relevance', true)
                ->set('frequency', 'daily')
                ->set('schedule_time', '08:30')
                ->set('recipients_text', 'director@buin.cl, supervisor@buin.cl')
                ->call('save')
                ->assertHasNoErrors();

            $report = ScheduledReport::latest('id')->firstOrFail();
            $this->assertSame('daily', $report->frequency);
            $this->assertCount(2, $report->recipients);
            $this->assertTrue($report->isDueAt());

            // 2. Vista previa solo incluye el caso de Alta Relevancia
            $this->actingAs($supervisor)
                ->get(route('reports.scheduled.preview', $report))
                ->assertOk()
                ->assertSee('Boletín Diario Alta Relevancia')
                ->assertSee('Balmaceda 777 (Relevante)')
                ->assertDontSee('Calle Normal 111');

            // 3. Comando programado envía el correo una vez y evita duplicados el mismo día
            $this->artisan('cad:run-scheduled-reports')->assertSuccessful();

            Mail::assertSent(ScheduledReportMail::class, 1);
            $report->refresh();
            $this->assertNotNull($report->last_run_at);
            $this->assertFalse($report->isDueAt());
            $this->assertDatabaseHas('audit_logs', ['action' => 'scheduled_report.sent']);

            // Segunda ejecución el mismo día no vuelve a enviar
            $this->artisan('cad:run-scheduled-reports')->assertSuccessful();
            Mail::assertSent(ScheduledReportMail::class, 1);
        } finally {
            Carbon::setTestNow();
        }
    }
}
