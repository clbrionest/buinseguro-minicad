<?php

namespace Tests\Feature;

use App\Livewire\FieldInspectorPanel;
use App\Models\Device;
use App\Models\Evidence;
use App\Models\Origin;
use App\Models\PatrolAssignment;
use App\Models\Procedure;
use App\Models\ProcedureType;
use App\Models\Sector;
use App\Models\User;
use App\Services\EvidenceImageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class FieldInspectorReportTest extends TestCase
{
    use RefreshDatabase;

    protected Sector $sector;

    protected Origin $origin;

    protected ProcedureType $type;

    protected Device $movil1;

    protected Device $movil2;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['Administrador', 'Supervisor', 'Operador', 'Inspector'] as $roleName) {
            Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
        }

        $this->sector = Sector::create(['name' => 'Buin Centro']);
        $this->origin = Origin::create(['name' => '1426']);
        $this->type = ProcedureType::create(['name' => 'Accidente Vehicular']);
        $this->movil1 = Device::create(['name' => 'M-01', 'operational_status' => 'Disponible']);
        $this->movil2 = Device::create(['name' => 'M-02', 'operational_status' => 'Disponible']);
    }

    public function test_evidence_image_service_resizes_and_optimizes_large_images(): void
    {
        Storage::fake('public');

        $largeImage = UploadedFile::fake()->image('foto-terreno.jpg', 2400, 1800);
        $service = app(EvidenceImageService::class);

        $storedPath = $service->storeOptimized($largeImage, 'evidences', 1600, 80);

        Storage::disk('public')->assertExists($storedPath);

        $contents = Storage::disk('public')->get($storedPath);
        $dimensions = getimagesizefromstring($contents);
        $this->assertIsArray($dimensions);
        $this->assertLessThanOrEqual(1600, $dimensions[0]);
        $this->assertLessThanOrEqual(1600, $dimensions[1]);
    }

    public function test_inspector_can_submit_dedicated_field_report_with_multiple_photos_own_metadata_and_view_recent_closed(): void
    {
        Storage::fake('public');

        $operator = User::factory()->create();
        $operator->assignRole('Operador');

        $inspector = User::factory()->create(['name' => 'Inspector Terreno']);
        $inspector->assignRole('Inspector');

        $otherInspector = User::factory()->create(['name' => 'Otro Inspector']);
        $otherInspector->assignRole('Inspector');

        $assignment1 = PatrolAssignment::create([
            'date' => today()->toDateString(),
            'shift_name' => 'Turno Mañana',
            'device_id' => $this->movil1->id,
            'sector_id' => $this->sector->id,
            'is_active' => true,
        ]);
        $assignment1->crew()->attach($inspector->id, ['role' => 'Inspector']);

        $assignment2 = PatrolAssignment::create([
            'date' => today()->toDateString(),
            'shift_name' => 'Turno Mañana',
            'device_id' => $this->movil2->id,
            'sector_id' => $this->sector->id,
            'is_active' => true,
        ]);
        $assignment2->crew()->attach($otherInspector->id, ['role' => 'Inspector']);

        $procedure = Procedure::create([
            'user_id' => $operator->id,
            'origin_id' => $this->origin->id,
            'sector_id' => $this->sector->id,
            'procedure_type_id' => $this->type->id,
            'initial_procedure_type_id' => $this->type->id,
            'device_id' => $this->movil1->id,
            'patrol_assignment_id' => $assignment1->id,
            'exact_address' => 'Balmaceda 650',
            'status' => 'En el Lugar',
            'metadata' => [
                'ppu_1' => 'ABCD-12',
                '_meta_authors' => ['ppu_1' => $operator->id],
            ],
        ]);

        // 1. Otro inspector de otro móvil NO puede abrir el informe de este caso (403)
        Livewire::actingAs($otherInspector)
            ->test(FieldInspectorPanel::class)
            ->call('openFieldReport', $procedure->id)
            ->assertForbidden();

        // 2. El inspector asignado abre el informe, intenta modificar ppu_1 (de operadora), agrega dato propio, sube 2 fotos y cierra con informe largo
        $photo1 = UploadedFile::fake()->image('terreno-1.jpg', 1800, 1200);
        $photo2 = UploadedFile::fake()->image('terreno-2.png', 1200, 900);
        $longNarrative = str_repeat("Se constata situación en terreno y se entrevista a involucrados.\n", 45);

        Livewire::actingAs($inspector)
            ->test(FieldInspectorPanel::class)
            ->call('openFieldReport', $procedure->id)
            ->assertSet('report_procedure_id', $procedure->id)
            ->set('reportMetaValues.ppu_1', 'HACK-99')
            ->set('reportCustomMetaLabel', 'Color Vehículo')
            ->set('reportCustomMetaValue', 'Gris Metálico')
            ->call('addReportCustomMeta')
            ->set('report_action_type', 'Cierre de Procedimiento')
            ->set('report_closure_resolution', 'SOLUCIONADO EN EL LUGAR')
            ->set('report_text', $longNarrative)
            ->set('report_photos', [$photo1, $photo2])
            ->call('saveFieldReport')
            ->assertHasNoErrors()
            ->assertDispatched('field-report-saved');

        $procedure->refresh();
        $this->assertSame('Cerrado', $procedure->status);
        $this->assertSame('SOLUCIONADO EN EL LUGAR', $procedure->closure_resolution);
        $this->assertSame('ABCD-12', $procedure->metadata['ppu_1']); // No pudo alterar dato de la operadora
        $this->assertSame('Gris Metálico', $procedure->metadata['color_vehiculo']); // Sí guardó dato propio
        $this->assertSame(2, Evidence::where('procedure_id', $procedure->id)->count());

        // 3. El caso cerrado aparece ahora en la pestaña "Cerrados Recientes"
        Livewire::actingAs($inspector)
            ->test(FieldInspectorPanel::class)
            ->set('proceduresTab', 'recent')
            ->assertSee('Balmaceda 650')
            ->assertSee('SOLUCIONADO EN EL LUGAR')
            ->call('openFieldReport', $procedure->id)
            ->assertSee('Vista de solo lectura');
    }
}
