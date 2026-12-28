<?php

namespace Tests\Feature;

use App\Livewire\GlobalSearchBar;
use App\Livewire\ProceduresHistory;
use App\Models\Call;
use App\Models\Origin;
use App\Models\Procedure;
use App\Models\ProcedureLog;
use App\Models\ProcedureType;
use App\Models\Sector;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class GlobalSearchAndExplorerTest extends TestCase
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
        $this->origin = Origin::create(['name' => 'WhatsApp Vecinal']);
        $this->type = ProcedureType::create(['name' => 'Vehículo Sospechoso']);
    }

    public function test_search_index_syncs_metadata_and_logs_with_ppu_rut_and_accent_normalization(): void
    {
        $supervisor = User::factory()->create();
        $supervisor->assignRole('Supervisor');

        $proc = Procedure::create([
            'user_id' => $supervisor->id,
            'origin_id' => $this->origin->id,
            'sector_id' => $this->sectorCentro->id,
            'procedure_type_id' => $this->type->id,
            'initial_procedure_type_id' => $this->type->id,
            'exact_address' => 'Balmaceda 450',
            'status' => 'En el Lugar',
            'metadata' => [
                'ppu' => 'AB-CD-12',
            ],
        ]);

        ProcedureLog::create([
            'procedure_id' => $proc->id,
            'user_id' => $supervisor->id,
            'action_type' => 'Novedad',
            'description' => 'Se entrevista a José Pérez (RUT 12.345.678-9) por vehículo blanco.',
        ]);

        $other = Procedure::create([
            'user_id' => $supervisor->id,
            'origin_id' => $this->origin->id,
            'sector_id' => $this->sectorCentro->id,
            'procedure_type_id' => $this->type->id,
            'initial_procedure_type_id' => $this->type->id,
            'exact_address' => 'Otra Calle 999',
            'status' => 'Cerrado',
        ]);

        // Búsqueda por patente compacta (sin guiones), nombre sin tilde y RUT sin puntos
        Livewire::actingAs($supervisor)
            ->test(ProceduresHistory::class)
            ->set('search', 'abcd12')
            ->assertSee('Balmaceda 450')
            ->assertDontSee('Otra Calle 999')
            ->set('search', 'jose 123456789')
            ->assertSee('Balmaceda 450')
            ->assertSee('Bitácora')
            ->assertDontSee('Otra Calle 999');

        // Comando de reindexación funciona correctamente
        $this->artisan('cad:reindex-search')->assertSuccessful();
    }

    public function test_global_search_bar_returns_procedures_and_classified_calls_respecting_roles(): void
    {
        $supervisor = User::factory()->create();
        $supervisor->assignRole('Supervisor');

        $operator = User::factory()->create();
        $operator->assignRole('Operador');
        $operator->sectors()->attach($this->sectorCentro->id);

        $inspector = User::factory()->create();
        $inspector->assignRole('Inspector');

        $procCentro = Procedure::create([
            'user_id' => $supervisor->id,
            'origin_id' => $this->origin->id,
            'sector_id' => $this->sectorCentro->id,
            'procedure_type_id' => $this->type->id,
            'initial_procedure_type_id' => $this->type->id,
            'exact_address' => 'Plaza Buin 10',
            'status' => 'Pendiente',
            'metadata' => ['ppu' => 'ZZ-YY-99'],
        ]);

        $procMaipo = Procedure::create([
            'user_id' => $supervisor->id,
            'origin_id' => $this->origin->id,
            'sector_id' => $this->sectorMaipo->id,
            'procedure_type_id' => $this->type->id,
            'initial_procedure_type_id' => $this->type->id,
            'exact_address' => 'Camino Maipo 888',
            'status' => 'Pendiente',
            'metadata' => ['ppu' => 'ZZ-YY-99'],
        ]);

        Call::create([
            'asterisk_id' => 'ast-global-1',
            'caller_id' => '+56988776655',
            'extension' => '101',
            'status' => 'completed',
            'classification' => 'Información General',
            'notes' => 'Vecino reporta patente ZZ-YY-99 estacionada en esquina.',
        ]);

        // Supervisor ve ambos procedimientos + llamada tipificada
        Livewire::actingAs($supervisor)
            ->test(GlobalSearchBar::class)
            ->call('open')
            ->set('query', 'zzyy99')
            ->assertSee('Plaza Buin 10')
            ->assertSee('Camino Maipo 888')
            ->set('query', 'ZZ-YY-99')
            ->assertSee('+56988776655')
            ->assertSee('Información General');

        // Operador solo ve el procedimiento de su sector (Buin Centro), NO Maipo
        Livewire::actingAs($operator)
            ->test(GlobalSearchBar::class)
            ->call('open')
            ->set('query', 'zzyy99')
            ->assertSee('Plaza Buin 10')
            ->assertDontSee('Camino Maipo 888');

        // Inspector bloqueado en servidor
        Livewire::actingAs($inspector)
            ->test(GlobalSearchBar::class)
            ->call('open')
            ->assertForbidden();
    }

    public function test_explorer_exports_excel_and_pdf_only_for_admin_and_supervisor(): void
    {
        Excel::fake();
        Excel::matchByRegex();

        $supervisor = User::factory()->create();
        $supervisor->assignRole('Supervisor');

        $operator = User::factory()->create();
        $operator->assignRole('Operador');
        $operator->sectors()->attach($this->sectorCentro->id);

        Procedure::create([
            'user_id' => $supervisor->id,
            'origin_id' => $this->origin->id,
            'sector_id' => $this->sectorCentro->id,
            'procedure_type_id' => $this->type->id,
            'initial_procedure_type_id' => $this->type->id,
            'exact_address' => 'Exportable 123',
            'status' => 'Cerrado',
            'metadata' => ['ppu' => 'KK-LL-44'],
        ]);

        // Supervisor puede exportar Excel y ver Informe PDF filtrado
        Livewire::actingAs($supervisor)
            ->test(ProceduresHistory::class)
            ->set('search', 'kkll44')
            ->call('exportToExcel')
            ->assertHasNoErrors();

        Excel::assertDownloaded('/Explorador_Procedimientos_.*\.xlsx/');

        $this->actingAs($supervisor)
            ->get(route('reports.procedures.print', ['q' => 'kkll44']))
            ->assertOk()
            ->assertSee('Exportable 123');

        // Operador bloqueado en exportación Excel y PDF filtrado
        Livewire::actingAs($operator)
            ->test(ProceduresHistory::class)
            ->call('exportToExcel')
            ->assertForbidden();

        $this->actingAs($operator)
            ->get(route('reports.procedures.print', ['q' => 'kkll44']))
            ->assertForbidden();
    }
}
