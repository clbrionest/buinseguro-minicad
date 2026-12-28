<?php

namespace Tests\Feature;

use App\Livewire\ProceduresHistory;
use App\Models\Origin;
use App\Models\Procedure;
use App\Models\ProcedureType;
use App\Models\Sector;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProceduresHistoryTest extends TestCase
{
    use RefreshDatabase;

    protected Sector $sectorCentro;

    protected Sector $sectorMaipo;

    protected Origin $originPhone;

    protected Origin $originWhatsapp;

    protected Origin $originRadio;

    protected ProcedureType $type;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['Administrador', 'Supervisor', 'Operador', 'Inspector'] as $roleName) {
            Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
        }

        $this->sectorCentro = Sector::create(['name' => 'Buin Centro']);
        $this->sectorMaipo = Sector::create(['name' => 'Maipo']);
        $this->originPhone = Origin::create(['name' => 'Central 1426']);
        $this->originWhatsapp = Origin::create(['name' => 'WhatsApp Vecinal']);
        $this->originRadio = Origin::create(['name' => 'Radio Patrulla']);
        $this->type = ProcedureType::create(['name' => 'Ruidos Molestos']);
    }

    public function test_inspector_cannot_access_procedures_history_and_operator_is_scoped_to_sectors(): void
    {
        $inspector = User::factory()->create();
        $inspector->assignRole('Inspector');

        $operator = User::factory()->create();
        $operator->assignRole('Operador');
        $operator->sectors()->attach($this->sectorCentro->id);

        $supervisor = User::factory()->create();
        $supervisor->assignRole('Supervisor');

        $this->actingAs($inspector)->get(route('reports.procedures'))->assertForbidden();
        $this->actingAs($operator)->get(route('reports.procedures'))->assertOk();
        $this->actingAs($supervisor)->get(route('reports.procedures'))->assertOk();

        Procedure::create([
            'user_id' => $supervisor->id,
            'origin_id' => $this->originWhatsapp->id,
            'sector_id' => $this->sectorCentro->id,
            'procedure_type_id' => $this->type->id,
            'initial_procedure_type_id' => $this->type->id,
            'exact_address' => 'WhatsApp Centro 101',
            'status' => 'Cerrado',
        ]);

        Procedure::create([
            'user_id' => $supervisor->id,
            'origin_id' => $this->originRadio->id,
            'sector_id' => $this->sectorMaipo->id,
            'procedure_type_id' => $this->type->id,
            'initial_procedure_type_id' => $this->type->id,
            'exact_address' => 'Radio Maipo 999',
            'status' => 'Cerrado',
        ]);

        // Operador solo ve el procedimiento de su sector asignado (aunque lo haya creado otro usuario por WhatsApp)
        Livewire::actingAs($operator)
            ->test(ProceduresHistory::class)
            ->assertSee('WhatsApp Centro 101')
            ->assertDontSee('Radio Maipo 999');
    }

    public function test_procedures_history_filters_non_phone_origins_and_high_relevance(): void
    {
        $supervisor = User::factory()->create();
        $supervisor->assignRole('Supervisor');

        Procedure::create([
            'user_id' => $supervisor->id,
            'origin_id' => $this->originPhone->id,
            'sector_id' => $this->sectorCentro->id,
            'procedure_type_id' => $this->type->id,
            'initial_procedure_type_id' => $this->type->id,
            'exact_address' => 'Caso Telefónico 1426',
            'status' => 'Cerrado',
            'is_high_relevance' => false,
        ]);

        Procedure::create([
            'user_id' => $supervisor->id,
            'origin_id' => $this->originWhatsapp->id,
            'sector_id' => $this->sectorCentro->id,
            'procedure_type_id' => $this->type->id,
            'initial_procedure_type_id' => $this->type->id,
            'exact_address' => 'Caso WhatsApp Relevante',
            'status' => 'En Proceso',
            'is_high_relevance' => true,
        ]);

        Procedure::create([
            'user_id' => $supervisor->id,
            'origin_id' => $this->originRadio->id,
            'sector_id' => $this->sectorCentro->id,
            'procedure_type_id' => $this->type->id,
            'initial_procedure_type_id' => $this->type->id,
            'exact_address' => 'Caso Radio Normal',
            'status' => 'Pendiente',
            'is_high_relevance' => false,
        ]);

        Livewire::actingAs($supervisor)
            ->test(ProceduresHistory::class)
            // Filtro "Otros Medios" (no telefónicos)
            ->set('channelScope', 'non_phone')
            ->assertSee('Caso WhatsApp Relevante')
            ->assertSee('Caso Radio Normal')
            ->assertDontSee('Caso Telefónico 1426')
            // Combinado con Alta Relevancia
            ->set('onlyHighRelevance', true)
            ->assertSee('Caso WhatsApp Relevante')
            ->assertDontSee('Caso Radio Normal')
            // Filtro "Telefónicos"
            ->set('onlyHighRelevance', false)
            ->set('channelScope', 'phone')
            ->assertSee('Caso Telefónico 1426')
            ->assertDontSee('Caso WhatsApp Relevante');
    }
}
