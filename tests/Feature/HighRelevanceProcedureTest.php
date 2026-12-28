<?php

namespace Tests\Feature;

use App\Livewire\ActiveProcedures;
use App\Livewire\CreateProcedure;
use App\Livewire\GeospatialAnalysis;
use App\Livewire\ReportsOverview;
use App\Livewire\ShowProcedure;
use App\Models\Device;
use App\Models\Origin;
use App\Models\PatrolAssignment;
use App\Models\Procedure;
use App\Models\ProcedureType;
use App\Models\Sector;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class HighRelevanceProcedureTest extends TestCase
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
        $this->origin = Origin::create(['name' => '1426']);
        $this->type = ProcedureType::create(['name' => 'Robo con Violencia']);
    }

    public function test_operator_can_create_and_toggle_high_relevance_while_inspector_cannot(): void
    {
        $operator = User::factory()->create();
        $operator->assignRole('Operador');
        $operator->sectors()->attach($this->sector->id);

        $inspector = User::factory()->create();
        $inspector->assignRole('Inspector');

        // 1. Crear procedimiento marcado como Alta Relevancia
        Livewire::actingAs($operator)
            ->test(CreateProcedure::class)
            ->set('origin_id', $this->origin->id)
            ->set('sector_id', $this->sector->id)
            ->set('procedure_type_id', $this->type->id)
            ->set('exact_address', 'Balmaceda 500')
            ->set('is_high_relevance', true)
            ->set('high_relevance_reason', 'Incidente de alto impacto vecinal')
            ->call('save')
            ->assertHasNoErrors();

        $procedure = Procedure::latest('id')->firstOrFail();
        $this->assertTrue($procedure->is_high_relevance);
        $this->assertSame('Incidente de alto impacto vecinal', $procedure->high_relevance_reason);

        // 2. Operador puede desmarcar y volver a marcar desde la ficha, registrando bitácora y auditoría
        Livewire::actingAs($operator)
            ->test(ShowProcedure::class, ['procedure' => $procedure])
            ->call('toggleHighRelevance')
            ->assertHasNoErrors();

        $procedure->refresh();
        $this->assertFalse($procedure->is_high_relevance);
        $this->assertDatabaseHas('audit_logs', ['action' => 'procedure.high_relevance_toggled']);

        // 3. Inspector no tiene permiso para cambiar la marca de Alta Relevancia
        $inspectorDevice = Device::create(['name' => 'M-99', 'operational_status' => 'Disponible']);
        $assignment = PatrolAssignment::create([
            'device_id' => $inspectorDevice->id,
            'sector_id' => $this->sector->id,
            'date' => now()->toDateString(),
            'shift_name' => 'Turno Día',
            'is_active' => true,
        ]);
        $assignment->crew()->attach($inspector->id, ['role' => 'Conductor']);
        $procedure->update(['device_id' => $inspectorDevice->id]);

        Livewire::actingAs($inspector)
            ->test(ShowProcedure::class, ['procedure' => $procedure])
            ->call('toggleHighRelevance')
            ->assertForbidden();
    }

    public function test_high_relevance_filter_works_in_console_reports_and_geospatial(): void
    {
        $supervisor = User::factory()->create();
        $supervisor->assignRole('Supervisor');

        Procedure::create([
            'user_id' => $supervisor->id,
            'origin_id' => $this->origin->id,
            'sector_id' => $this->sector->id,
            'procedure_type_id' => $this->type->id,
            'initial_procedure_type_id' => $this->type->id,
            'exact_address' => 'Caso Relevante 100',
            'latitude' => -33.7320,
            'longitude' => -70.7420,
            'status' => 'Pendiente',
            'is_high_relevance' => true,
        ]);

        Procedure::create([
            'user_id' => $supervisor->id,
            'origin_id' => $this->origin->id,
            'sector_id' => $this->sector->id,
            'procedure_type_id' => $this->type->id,
            'initial_procedure_type_id' => $this->type->id,
            'exact_address' => 'Caso Normal 200',
            'latitude' => -33.7330,
            'longitude' => -70.7430,
            'status' => 'Pendiente',
            'is_high_relevance' => false,
        ]);

        // Consola activa
        Livewire::actingAs($supervisor)
            ->test(ActiveProcedures::class)
            ->set('onlyHighRelevance', true)
            ->assertSee('Caso Relevante 100')
            ->assertDontSee('Caso Normal 200');

        // Reportes / Estadísticas
        Livewire::actingAs($supervisor)
            ->test(ReportsOverview::class)
            ->set('onlyHighRelevance', true)
            ->assertSee('Caso Relevante 100')
            ->assertDontSee('Caso Normal 200');

        // Análisis Geoespacial
        Livewire::actingAs($supervisor)
            ->test(GeospatialAnalysis::class)
            ->set('onlyHighRelevance', true)
            ->assertDispatched('update-geospatial-data', function ($name, $params) {
                return ($params['payload']['summary']['total_points'] ?? null) === 1;
            });
    }
}
