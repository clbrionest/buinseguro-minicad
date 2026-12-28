<?php

namespace Tests\Feature;

use App\Livewire\ReportsOverview;
use App\Models\Call;
use App\Models\Device;
use App\Models\Origin;
use App\Models\Procedure;
use App\Models\ProcedureType;
use App\Models\Sector;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class StatisticsV2Test extends TestCase
{
    use RefreshDatabase;

    protected Sector $sectorCentro;

    protected Sector $sectorMaipo;

    protected Origin $origin;

    protected ProcedureType $typeRuidos;

    protected ProcedureType $typeAccidente;

    protected Device $movil1;

    protected Device $movil2;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['Administrador', 'Supervisor', 'Operador', 'Inspector'] as $roleName) {
            Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
        }

        $this->sectorCentro = Sector::create(['name' => 'Buin Centro']);
        $this->sectorMaipo = Sector::create(['name' => 'Maipo']);
        $this->origin = Origin::create(['name' => '1426']);
        $this->typeRuidos = ProcedureType::create(['name' => 'Ruidos Molestos']);
        $this->typeAccidente = ProcedureType::create(['name' => 'Accidente Vehicular']);
        $this->movil1 = Device::create(['name' => 'M-01', 'operational_status' => 'Disponible']);
        $this->movil2 = Device::create(['name' => 'M-02', 'operational_status' => 'Disponible']);
    }

    public function test_only_admin_and_supervisor_can_access_statistics_and_executive_pdf(): void
    {
        $operator = User::factory()->create();
        $operator->assignRole('Operador');

        $supervisor = User::factory()->create();
        $supervisor->assignRole('Supervisor');

        $inspector = User::factory()->create();
        $inspector->assignRole('Inspector');

        $this->actingAs($inspector)->get(route('reports.index'))->assertForbidden();
        $this->actingAs($operator)->get(route('reports.index'))->assertOk();
        $this->actingAs($operator)->get(route('reports.executive'))->assertForbidden();

        $this->actingAs($supervisor)->get(route('reports.index'))->assertOk();
        $this->actingAs($supervisor)->get(route('reports.executive'))->assertOk();
    }

    public function test_statistics_v2_dispatches_reactive_charts_and_computes_derivations_telephony_and_rankings(): void
    {
        $supervisor = User::factory()->create(['name' => 'Supervisor Turno']);
        $supervisor->assignRole('Supervisor');

        $operadorAna = User::factory()->create(['name' => 'Ana Operadora']);
        $operadorAna->assignRole('Operador');

        $now = Carbon::now();

        // Caso 1 (hoy): Derivado a Bomberos y cerrado, con SLA de 10 min
        $p1 = Procedure::create([
            'user_id' => $operadorAna->id,
            'origin_id' => $this->origin->id,
            'sector_id' => $this->sectorCentro->id,
            'procedure_type_id' => $this->typeAccidente->id,
            'initial_procedure_type_id' => $this->typeAccidente->id,
            'device_id' => $this->movil1->id,
            'exact_address' => 'Balmaceda 450',
            'status' => 'Cerrado',
            'dispatched_at' => $now->copy()->subMinutes(20),
            'arrived_at' => $now->copy()->subMinutes(10),
            'closed_at' => $now->copy()->subMinutes(2),
            'metadata' => [
                '_derived_to' => 'DERIVADO A BOMBEROS',
                '_closure_resolution' => 'Derivado a DERIVADO A BOMBEROS',
            ],
        ]);
        $p1->created_at = $now->copy()->subMinutes(25);
        $p1->save();

        // Caso 2 (hace 3 días): Solucionado en el lugar en Maipo
        $p2 = Procedure::create([
            'user_id' => $supervisor->id,
            'origin_id' => $this->origin->id,
            'sector_id' => $this->sectorMaipo->id,
            'procedure_type_id' => $this->typeRuidos->id,
            'initial_procedure_type_id' => $this->typeRuidos->id,
            'device_id' => $this->movil2->id,
            'exact_address' => 'Camino Buin Maipo 1200',
            'status' => 'Cerrado',
            'metadata' => [
                '_closure_resolution' => 'SOLUCIONADO EN EL LUGAR',
            ],
        ]);
        $p2->created_at = $now->copy()->subDays(3);
        $p2->save();

        // Telefonía: 1 llamado vinculado + 1 llamado tipificado
        Call::create([
            'asterisk_id' => 'ast-stat-1',
            'caller_id' => '+56911112222',
            'extension' => '101',
            'status' => 'completed',
            'procedure_id' => $p1->id,
        ]);

        Call::create([
            'asterisk_id' => 'ast-stat-2',
            'caller_id' => '+56933334444',
            'extension' => '101',
            'status' => 'completed',
            'classification' => 'Información General',
            'notes' => 'Consulta horario farmacia de turno.',
        ]);

        // 1. Vista 7 días incluye ambos casos, derivaciones, telefonía, rankings y emite evento update-charts
        Livewire::actingAs($supervisor)
            ->test(ReportsOverview::class)
            ->call('applyDatePreset', '7d')
            ->assertDispatched('update-charts')
            ->assertDispatched('update-heatmap')
            ->assertSee('DERIVADO A BOMBEROS')
            ->assertSee('SOLUCIONADO EN EL LUGAR')
            ->assertSee('Ana Operadora')
            ->assertSee('M-01')
            ->assertSee('Total: 2')
            ->assertSee('Información General');

        // 2. Preset "Hoy" filtra solo el caso de hoy (Balmaceda 450) y excluye el de hace 3 días
        Livewire::actingAs($supervisor)
            ->test(ReportsOverview::class)
            ->call('applyDatePreset', 'today')
            ->assertDispatched('update-charts')
            ->assertSee('Balmaceda 450')
            ->assertDontSee('Camino Buin Maipo 1200');

        // 3. Resumen Ejecutivo PDF muestra los indicadores y registra auditoría
        $this->actingAs($supervisor)
            ->get(route('reports.executive', [
                'start_date' => $now->copy()->subDays(6)->format('Y-m-d'),
                'end_date' => $now->format('Y-m-d'),
            ]))
            ->assertOk()
            ->assertSee('Resumen Ejecutivo de Estadísticas Operativas')
            ->assertSee('escudo.svg')
            ->assertSee('DERIVADO A BOMBEROS')
            ->assertSee('Ana Operadora');

        $this->assertDatabaseHas('audit_logs', ['action' => 'procedure.export']);
    }
}
