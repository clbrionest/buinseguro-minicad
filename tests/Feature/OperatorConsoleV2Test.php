<?php

namespace Tests\Feature;

use App\Exports\ProceduresExport;
use App\Livewire\ActiveProcedures;
use App\Livewire\CallsReport;
use App\Livewire\OperatorReports;
use App\Models\Call;
use App\Models\Device;
use App\Models\OperatorShift;
use App\Models\Origin;
use App\Models\Procedure;
use App\Models\ProcedureType;
use App\Models\Sector;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class OperatorConsoleV2Test extends TestCase
{
    use RefreshDatabase;

    protected Sector $sector;

    protected Origin $origin;

    protected ProcedureType $typeAccidente;

    protected ProcedureType $typeRuidos;

    protected Device $movil7;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['Administrador', 'Supervisor', 'Operador', 'Inspector'] as $roleName) {
            Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
        }

        $this->sector = Sector::create(['name' => 'Buin Centro']);
        $this->origin = Origin::create(['name' => '1426']);
        $this->typeAccidente = ProcedureType::create(['name' => 'Accidente Vehicular']);
        $this->typeRuidos = ProcedureType::create(['name' => 'Ruidos Molestos']);
        $this->movil7 = Device::create(['name' => 'M-07', 'operational_status' => 'Disponible']);
    }

    public function test_dashboard_supports_derivados_filter_type_and_device_search_stale_badge_and_fleet_audit(): void
    {
        $operator = User::factory()->create(['extension' => '101']);
        $operator->assignRole('Operador');
        $operator->sectors()->attach($this->sector->id);

        $derivedProc = Procedure::create([
            'user_id' => $operator->id,
            'origin_id' => $this->origin->id,
            'sector_id' => $this->sector->id,
            'procedure_type_id' => $this->typeAccidente->id,
            'initial_procedure_type_id' => $this->typeAccidente->id,
            'device_id' => $this->movil7->id,
            'exact_address' => 'Balmaceda 800',
            'status' => 'Derivado',
        ]);
        $derivedProc->created_at = Carbon::now()->subMinutes(45);
        $derivedProc->save();

        Procedure::create([
            'user_id' => $operator->id,
            'origin_id' => $this->origin->id,
            'sector_id' => $this->sector->id,
            'procedure_type_id' => $this->typeRuidos->id,
            'initial_procedure_type_id' => $this->typeRuidos->id,
            'exact_address' => 'San Martín 300',
            'status' => 'Pendiente',
        ]);

        Livewire::actingAs($operator)
            ->test(ActiveProcedures::class)
            ->assertSee('Derivados')
            ->assertSee('sin novedad')
            ->call('toggleStatusFilter', 'Derivado')
            ->assertSee('Balmaceda 800')
            ->assertDontSee('San Martín 300')
            ->call('toggleStatusFilter', 'Derivado')
            ->set('search', 'M-07')
            ->assertSee('Balmaceda 800')
            ->assertDontSee('San Martín 300')
            ->set('search', 'Ruidos')
            ->assertSee('San Martín 300')
            ->assertDontSee('Balmaceda 800')
            ->call('updateDeviceStatus', $this->movil7->id, 'Punto Fijo');

        $this->assertSame('Punto Fijo', $this->movil7->fresh()->operational_status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'device.status_changed']);
    }

    public function test_calls_report_filters_unattended_by_date_and_classification(): void
    {
        $operator = User::factory()->create(['extension' => '101']);
        $operator->assignRole('Operador');

        // Llamada sin atender (hoy)
        Call::create([
            'asterisk_id' => 'ast-unattended-1',
            'caller_id' => '+56910001000',
            'extension' => '101',
            'status' => 'completed',
        ]);

        // Llamada tipificada (hoy)
        Call::create([
            'asterisk_id' => 'ast-classified-1',
            'caller_id' => '+56920002000',
            'extension' => '101',
            'status' => 'completed',
            'classification' => 'Información General',
            'notes' => 'Consulta por farmacia de turno.',
        ]);

        // Llamada antigua (hace 10 días)
        $oldCall = Call::create([
            'asterisk_id' => 'ast-old-1',
            'caller_id' => '+56930003000',
            'extension' => '101',
            'status' => 'completed',
        ]);
        $oldCall->created_at = Carbon::now()->subDays(10);
        $oldCall->save();

        Livewire::actingAs($operator)
            ->test(CallsReport::class)
            ->set('filterStatus', 'unattended')
            ->assertSee('+56910001000')
            ->assertDontSee('+56920002000')
            ->set('startDate', Carbon::now()->format('Y-m-d'))
            ->set('endDate', Carbon::now()->format('Y-m-d'))
            ->assertSee('+56910001000')
            ->assertDontSee('+56930003000')
            ->call('clearFilters')
            ->set('filterClassification', 'Información General')
            ->assertSee('+56920002000')
            ->assertDontSee('+56910001000');
    }

    public function test_operator_reports_applies_current_shift_filter_and_exports_own_excel(): void
    {
        Excel::fake();

        $operator = User::factory()->create(['extension' => '101']);
        $operator->assignRole('Operador');
        $operator->sectors()->attach($this->sector->id);

        OperatorShift::create([
            'shift_type' => 'Turno Mañana',
            'opened_by_user_id' => $operator->id,
            'started_at' => Carbon::now()->subHours(2),
            'is_active' => true,
        ]);

        $myProc = Procedure::create([
            'user_id' => $operator->id,
            'origin_id' => $this->origin->id,
            'sector_id' => $this->sector->id,
            'procedure_type_id' => $this->typeAccidente->id,
            'initial_procedure_type_id' => $this->typeAccidente->id,
            'exact_address' => 'Av. Condell 150',
            'status' => 'Cerrado',
        ]);

        Call::create([
            'asterisk_id' => 'ast-my-cls-1',
            'caller_id' => '+56977776666',
            'extension' => '101',
            'status' => 'completed',
            'classification' => 'Información General',
            'notes' => 'Orientador sin novedad.',
        ]);

        Livewire::actingAs($operator)
            ->test(OperatorReports::class)
            ->call('applyCurrentShiftFilter')
            ->assertSet('startDate', Carbon::now()->subHours(2)->format('Y-m-d'))
            ->assertSee('Av. Condell 150')
            ->set('activeTab', 'calls')
            ->assertSee('Información General: 1')
            ->call('exportMyCasesToExcel');

        $expectedFile = 'Mis_Gestiones_'.now()->format('Y-m-d_H-i').'.xlsx';
        Excel::assertDownloaded($expectedFile, function (ProceduresExport $export) use ($operator, $myProc) {
            $rows = $export->query()->get();

            return (int) $export->user_id === (int) $operator->id
                && $rows->count() === 1
                && $rows->first()->id === $myProc->id;
        });
    }
}
