<?php

namespace Tests\Feature;

use App\Livewire\ReportsOverview;
use App\Models\Origin;
use App\Models\Procedure;
use App\Models\ProcedureType;
use App\Models\Sector;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class OperatorBasicReportsTest extends TestCase
{
    use RefreshDatabase;

    protected Sector $sectorCentro;

    protected Sector $sectorMaipo;

    protected Origin $origin;

    protected ProcedureType $type;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['Administrador', 'Supervisor', 'Operador', 'Inspector'] as $roleName) {
            Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
        }

        $this->sectorCentro = Sector::create(['name' => 'Buin Centro']);
        $this->sectorMaipo = Sector::create(['name' => 'Maipo']);
        $this->origin = Origin::create(['name' => '1426']);
        $this->type = ProcedureType::create(['name' => 'Ruidos Molestos']);
    }

    public function test_operator_sees_only_basic_charts_scoped_to_assigned_sectors_and_cannot_export(): void
    {
        $operator = User::factory()->create();
        $operator->assignRole('Operador');
        $operator->sectors()->attach($this->sectorCentro->id);

        $supervisor = User::factory()->create();
        $supervisor->assignRole('Supervisor');

        Procedure::create([
            'user_id' => $supervisor->id,
            'origin_id' => $this->origin->id,
            'sector_id' => $this->sectorCentro->id,
            'procedure_type_id' => $this->type->id,
            'initial_procedure_type_id' => $this->type->id,
            'exact_address' => 'Balmaceda 100',
            'status' => 'Cerrado',
        ]);

        Procedure::create([
            'user_id' => $supervisor->id,
            'origin_id' => $this->origin->id,
            'sector_id' => $this->sectorMaipo->id,
            'procedure_type_id' => $this->type->id,
            'initial_procedure_type_id' => $this->type->id,
            'exact_address' => 'Maipo 999',
            'status' => 'Cerrado',
        ]);

        // 1. Operador ve gráficos básicos pero NO exportación, NO rankings ni mapa de calor
        Livewire::actingAs($operator)
            ->test(ReportsOverview::class)
            ->assertSee('Procedimientos por Sector')
            ->assertSee('Tendencia Diaria')
            ->assertSee('Top Tipos de Incidente')
            ->assertDontSee('Exportar Excel')
            ->assertDontSee('Resumen PDF')
            ->assertDontSee('Gestión por Operador')
            ->assertDontSee('Mapa de Calor Territorial')
            ->assertDontSee('Maipo 999')
            // 2. Acción directa de exportación Excel bloqueada en servidor (403)
            ->call('exportToExcel')
            ->assertForbidden();

        // 3. Resumen ejecutivo PDF bloqueado para Operador
        $this->actingAs($operator)->get(route('reports.executive'))->assertForbidden();
    }
}
