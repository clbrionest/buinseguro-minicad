<?php

namespace Tests\Feature;

use App\Livewire\GeospatialAnalysis;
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

class GeospatialAnalysisTest extends TestCase
{
    use RefreshDatabase;

    protected Sector $sectorCentro;

    protected Sector $sectorMaipo;

    protected Origin $origin;

    protected ProcedureType $typeRuidos;

    protected ProcedureType $typeRobo;

    protected Device $movil1;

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
        $this->typeRobo = ProcedureType::create(['name' => 'Robo en Lugar Habitado']);
        $this->movil1 = Device::create(['name' => 'M-01', 'operational_status' => 'Disponible']);
    }

    public function test_only_admin_and_supervisor_can_access_geospatial_analysis(): void
    {
        $operator = User::factory()->create();
        $operator->assignRole('Operador');

        $inspector = User::factory()->create();
        $inspector->assignRole('Inspector');

        $supervisor = User::factory()->create();
        $supervisor->assignRole('Supervisor');

        $admin = User::factory()->create();
        $admin->assignRole('Administrador');

        $this->actingAs($operator)->get(route('reports.geospatial'))->assertForbidden();
        $this->actingAs($inspector)->get(route('reports.geospatial'))->assertForbidden();

        $this->actingAs($supervisor)->get(route('reports.geospatial'))->assertOk();
        $this->actingAs($admin)->get(route('reports.geospatial'))->assertOk();
    }

    public function test_compute_hotspots_clusters_nearby_points_and_ignores_isolated_ones(): void
    {
        $points = [
            // 3 puntos a menos de 80 metros entre sí en Buin Centro
            [
                'lat' => -33.732000,
                'lng' => -70.742000,
                'sector' => 'Buin Centro',
                'address' => 'Balmaceda 300',
                'type' => 'Ruidos Molestos',
            ],
            [
                'lat' => -33.732250,
                'lng' => -70.742150,
                'sector' => 'Buin Centro',
                'address' => 'Balmaceda 320',
                'type' => 'Ruidos Molestos',
            ],
            [
                'lat' => -33.731850,
                'lng' => -70.741900,
                'sector' => 'Buin Centro',
                'address' => 'Carlos Condell 110',
                'type' => 'Robo en Lugar Habitado',
            ],
            // 1 punto aislado a más de 3 km en Maipo
            [
                'lat' => -33.758500,
                'lng' => -70.775000,
                'sector' => 'Maipo',
                'address' => 'Camino Buin Maipo 1500',
                'type' => 'Robo en Lugar Habitado',
            ],
        ];

        $hotspots = GeospatialAnalysis::computeHotspots($points, threshold: 3, radiusMeters: 150);

        $this->assertCount(1, $hotspots);
        $this->assertSame(3, $hotspots[0]['count']);
        $this->assertSame('Buin Centro', $hotspots[0]['sector']);
        $this->assertSame('Ruidos Molestos', $hotspots[0]['top_type']);
        $this->assertStringContainsString('Ruidos Molestos: 2', $hotspots[0]['breakdown']);
        $this->assertStringContainsString('Robo en Lugar Habitado: 1', $hotspots[0]['breakdown']);

        // Con umbral 4 no debe detectar focos
        $this->assertCount(0, GeospatialAnalysis::computeHotspots($points, threshold: 4, radiusMeters: 150));
    }

    public function test_geospatial_filters_by_time_slot_day_group_sector_and_dispatches_payload(): void
    {
        $supervisor = User::factory()->create();
        $supervisor->assignRole('Supervisor');

        // Fijamos una fecha conocida (Miércoles 10 de diciembre 2026) para pruebas determinísticas de fin de semana / laboral
        Carbon::setTestNow(Carbon::create(2026, 12, 10, 12, 0, 0));

        try {
            $saturdayNight = Carbon::create(2026, 12, 5, 22, 30, 0); // Sábado 22:30 (weekend + noche)
            $tuesdayMorning = Carbon::create(2026, 12, 8, 9, 15, 0); // Martes 09:15 (weekdays + manana)

            // 3 casos cercanos el sábado en la noche en Buin Centro (forman 1 foco crítico)
            foreach ([
                [-33.73200, -70.74200, 'Balmaceda 301'],
                [-33.73215, -70.74210, 'Balmaceda 315'],
                [-33.73190, -70.74195, 'Balmaceda 290'],
            ] as [$lat, $lng, $address]) {
                $p = Procedure::create([
                    'user_id' => $supervisor->id,
                    'origin_id' => $this->origin->id,
                    'sector_id' => $this->sectorCentro->id,
                    'procedure_type_id' => $this->typeRuidos->id,
                    'initial_procedure_type_id' => $this->typeRuidos->id,
                    'device_id' => $this->movil1->id,
                    'exact_address' => $address,
                    'latitude' => $lat,
                    'longitude' => $lng,
                    'status' => 'Cerrado',
                ]);
                $p->created_at = $saturdayNight;
                $p->save();
            }

            // 1 caso el martes en la mañana en Maipo
            $pMaipo = Procedure::create([
                'user_id' => $supervisor->id,
                'origin_id' => $this->origin->id,
                'sector_id' => $this->sectorMaipo->id,
                'procedure_type_id' => $this->typeRobo->id,
                'initial_procedure_type_id' => $this->typeRobo->id,
                'exact_address' => 'Camino Maipo 800',
                'latitude' => -33.75800,
                'longitude' => -70.77500,
                'status' => 'En Proceso',
            ]);
            $pMaipo->created_at = $tuesdayMorning;
            $pMaipo->save();

            // 1 caso SIN coordenadas (debe excluirse siempre del análisis geoespacial)
            $pNoCoords = Procedure::create([
                'user_id' => $supervisor->id,
                'origin_id' => $this->origin->id,
                'sector_id' => $this->sectorCentro->id,
                'procedure_type_id' => $this->typeRuidos->id,
                'initial_procedure_type_id' => $this->typeRuidos->id,
                'exact_address' => 'Sin Coordenadas 123',
                'status' => 'Pendiente',
            ]);
            $pNoCoords->created_at = $tuesdayMorning;
            $pNoCoords->save();

            // 1. Vista por defecto (30d): 4 puntos geolocalizados y 1 foco crítico en Buin Centro
            Livewire::actingAs($supervisor)
                ->test(GeospatialAnalysis::class)
                ->assertDispatched('update-geospatial-data', function ($name, $params) {
                    $payload = $params['payload'] ?? [];

                    return ($payload['summary']['total_points'] ?? null) === 4
                        && ($payload['summary']['total_hotspots'] ?? null) === 1
                        && ($payload['summary']['top_sector'] ?? null) === 'Buin Centro';
                })
                ->assertSee('Balmaceda 301')
                // 2. Filtro franja horaria "noche" + "weekend": solo los 3 casos del sábado 22:30
                ->set('timeSlot', 'noche')
                ->set('dayGroup', 'weekend')
                ->assertDispatched('update-geospatial-data', function ($name, $params) {
                    $payload = $params['payload'] ?? [];

                    return ($payload['summary']['total_points'] ?? null) === 3
                        && ($payload['summary']['total_hotspots'] ?? null) === 1
                        && ($payload['summary']['peak_hour'] ?? null) === '22:00';
                })
                // 3. Filtro por sector Maipo en la mañana laboral: 1 punto y 0 focos
                ->set('timeSlot', 'manana')
                ->set('dayGroup', 'weekdays')
                ->set('sector_id', $this->sectorMaipo->id)
                ->assertDispatched('update-geospatial-data', function ($name, $params) {
                    $payload = $params['payload'] ?? [];

                    return ($payload['summary']['total_points'] ?? null) === 1
                        && ($payload['summary']['total_hotspots'] ?? null) === 0
                        && ($payload['summary']['top_sector'] ?? null) === 'Maipo';
                })
                // 4. Limpiar filtros restaura los 4 puntos y 1 foco
                ->call('clearFilters')
                ->assertSet('sector_id', '')
                ->assertSet('timeSlot', '')
                ->assertSet('dayGroup', '')
                ->assertDispatched('update-geospatial-data', function ($name, $params) {
                    $payload = $params['payload'] ?? [];

                    return ($payload['summary']['total_points'] ?? null) === 4
                        && ($payload['summary']['total_hotspots'] ?? null) === 1;
                });
        } finally {
            Carbon::setTestNow();
        }
    }
}
