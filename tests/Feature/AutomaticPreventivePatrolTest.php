<?php

namespace Tests\Feature;

use App\Livewire\CreatePreventivePatrol;
use App\Livewire\FieldInspectorPanel;
use App\Livewire\ShowPreventivePatrol;
use App\Models\Device;
use App\Models\Landmark;
use App\Models\PatrolAssignment;
use App\Models\PreventivePatrol;
use App\Models\Sector;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AutomaticPreventivePatrolTest extends TestCase
{
    use RefreshDatabase;

    protected Sector $sector;

    protected Device $device;

    protected Landmark $plazaBuin;

    protected Landmark $estacionBuin;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['Administrador', 'Supervisor', 'Operador', 'Inspector'] as $roleName) {
            Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
        }

        $this->sector = Sector::create(['name' => 'Buin Centro']);
        $this->device = Device::create(['name' => 'M-10', 'operational_status' => 'Disponible']);

        $this->plazaBuin = Landmark::create([
            'name' => 'Plaza de Armas Buin',
            'address' => 'Balmaceda 300',
            'latitude' => -33.732000,
            'longitude' => -70.742000,
            'sector_id' => $this->sector->id,
        ]);

        $this->estacionBuin = Landmark::create([
            'name' => 'Estación Metrotrén Buin',
            'address' => 'Av. Estación 100',
            'latitude' => -33.745000,
            'longitude' => -70.745000,
            'sector_id' => $this->sector->id,
        ]);
    }

    public function test_automatic_patrol_starts_blank_and_auto_registers_route_landmarks_and_stops(): void
    {
        $operator = User::factory()->create();
        $operator->assignRole('Operador');
        $operator->sectors()->attach($this->sector->id);

        Livewire::actingAs($operator)
            ->test(CreatePreventivePatrol::class)
            ->call('openModal')
            ->set('tracking_mode', PreventivePatrol::MODE_AUTOMATICO)
            ->set('device_id', $this->device->id)
            ->set('sector_id', $this->sector->id)
            ->set('selected_landmarks', [(string) $this->plazaBuin->id]) // Debe ignorarse en modo automático
            ->call('save')
            ->assertHasNoErrors();

        $patrol = PreventivePatrol::latest('id')->firstOrFail();

        $this->assertTrue($patrol->isAutomatic());
        $this->assertSame(0, $patrol->checkpoints()->count());
        $this->assertEmpty($patrol->gps_route);
        $this->assertEmpty($patrol->gps_stops);

        $t0 = Carbon::create(2026, 12, 23, 10, 0, 0);

        // 1. Punto inicial lejos de cualquier hito
        $patrol->recordGpsPoint(-33.720000, -70.730000, 10.0, $t0);
        $patrol->refresh();
        $this->assertCount(1, $patrol->gps_route);
        $this->assertSame(0, $patrol->checkpoints()->count());
        $this->assertCount(0, $patrol->gps_stops);

        // 2. Móvil pasa a ~15m de Plaza de Armas Buin -> se registra y valida automáticamente el hito
        $patrol->recordGpsPoint(-33.732100, -70.742050, 5.0, $t0->copy()->addMinutes(3));
        $patrol->refresh();
        $this->assertSame(1, $patrol->checkpoints()->count());
        $checkpoint = $patrol->checkpoints()->first();
        $this->assertSame($this->plazaBuin->id, $checkpoint->landmark_id);
        $this->assertSame('Validado', $checkpoint->status);

        // 3. Móvil permanece detenido en Plaza de Armas durante 3 minutos -> no duplica el hito y registra 1 detención
        $patrol->recordGpsPoint(-33.732110, -70.742040, 0.0, $t0->copy()->addMinutes(6));
        $patrol->refresh();
        $this->assertSame(1, $patrol->checkpoints()->count());
        $this->assertCount(1, $patrol->gps_stops);
        $this->assertGreaterThanOrEqual(180, $patrol->gps_stops[0]['duration_seconds']);
        $this->assertSame('Plaza de Armas Buin', $patrol->gps_stops[0]['landmark_name']);

        // 4. Sigue detenido 2 minutos más -> actualiza la misma detención en vez de duplicarla
        $patrol->recordGpsPoint(-33.732105, -70.742045, 0.0, $t0->copy()->addMinutes(8));
        $patrol->refresh();
        $this->assertCount(1, $patrol->gps_stops);
        $this->assertGreaterThanOrEqual(300, $patrol->gps_stops[0]['duration_seconds']);
    }

    public function test_inspector_and_operator_can_finalize_automatic_patrol(): void
    {
        $inspector = User::factory()->create();
        $inspector->assignRole('Inspector');

        $operator = User::factory()->create();
        $operator->assignRole('Operador');

        $assignment = PatrolAssignment::create([
            'device_id' => $this->device->id,
            'sector_id' => $this->sector->id,
            'date' => now()->toDateString(),
            'shift_name' => 'Turno Mañana',
            'is_active' => true,
        ]);
        $assignment->crew()->attach($inspector->id, ['role' => 'Conductor']);

        // 1. Inspector finaliza desde Consola Terreno
        $patrolInspector = PreventivePatrol::create([
            'folio' => 'PAT-2026-9001',
            'device_id' => $this->device->id,
            'sector_id' => $this->sector->id,
            'user_id' => $operator->id,
            'patrol_type' => 'Ronda Preventiva General',
            'tracking_mode' => PreventivePatrol::MODE_AUTOMATICO,
            'status' => 'En Curso',
            'started_at' => now()->subMinutes(30),
        ]);

        Livewire::actingAs($inspector)
            ->test(FieldInspectorPanel::class)
            ->call('completeActivePatrol')
            ->assertHasNoErrors();

        $patrolInspector->refresh();
        $this->assertSame('Completado', $patrolInspector->status);
        $this->assertNotNull($patrolInspector->ended_at);

        // 2. Operador finaliza desde vista de detalle del patrullaje
        $patrolOperator = PreventivePatrol::create([
            'folio' => 'PAT-2026-9002',
            'device_id' => $this->device->id,
            'sector_id' => $this->sector->id,
            'user_id' => $operator->id,
            'patrol_type' => 'Ronda Preventiva General',
            'tracking_mode' => PreventivePatrol::MODE_AUTOMATICO,
            'status' => 'En Curso',
            'started_at' => now()->subMinutes(20),
        ]);

        Livewire::actingAs($operator)
            ->test(ShowPreventivePatrol::class, ['patrol' => $patrolOperator])
            ->set('completion_notes', 'Cierre desde central sin novedades.')
            ->call('completePatrol')
            ->assertHasNoErrors();

        $patrolOperator->refresh();
        $this->assertSame('Completado', $patrolOperator->status);
        $this->assertNotNull($patrolOperator->ended_at);
    }
}
