<?php

namespace Tests\Feature;

use App\Livewire\CallsReport;
use App\Models\Call;
use App\Models\SystemCatalogItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CallsClassificationStyleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'Operador', 'guard_name' => 'web']);
    }

    public function test_calls_report_renders_configured_classification_color_and_icon(): void
    {
        $operator = User::factory()->create();
        $operator->assignRole('Operador');

        SystemCatalogItem::updateOrCreate(
            ['catalog_group' => 'call_classifications', 'name' => 'Pitanza / Broma'],
            ['code' => 'PRANK', 'icon' => 'fa-triangle-exclamation', 'color' => 'red', 'is_active' => true]
        );

        SystemCatalogItem::updateOrCreate(
            ['catalog_group' => 'call_classifications', 'name' => 'Derivado a otra Institución'],
            ['code' => 'REFERRED', 'icon' => 'fa-share-from-square', 'color' => 'purple', 'is_active' => true]
        );

        Call::create([
            'asterisk_id' => 'ast-color-1',
            'caller_id' => '+56911112222',
            'extension' => '101',
            'status' => 'completed',
            'classification' => 'Pitanza / Broma',
            'notes' => 'Broma reiterada',
        ]);

        Call::create([
            'asterisk_id' => 'ast-color-2',
            'caller_id' => '+56933334444',
            'extension' => '101',
            'status' => 'completed',
            'classification' => 'Derivado a otra Institución',
            'notes' => 'Derivado a Carabineros',
        ]);

        Livewire::actingAs($operator)
            ->test(CallsReport::class)
            ->assertSeeHtml('bg-rose-100 text-rose-800 border-rose-300')
            ->assertSeeHtml('fa-triangle-exclamation')
            ->assertSeeHtml('bg-indigo-100 text-indigo-800 border-indigo-300')
            ->assertSeeHtml('fa-share-from-square');
    }
}
