<?php

namespace Tests\Feature;

use App\Livewire\ActiveProcedures;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ConnectionIndicatorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'Operador', 'guard_name' => 'web']);
    }

    public function test_connection_indicator_is_rendered_when_enabled_in_config(): void
    {
        config(['cad.show_connection_indicator' => true]);

        $operator = User::factory()->create();
        $operator->assignRole('Operador');

        Livewire::actingAs($operator)
            ->test(ActiveProcedures::class)
            ->assertSeeHtml('data-cad-connection-indicator')
            ->assertDontSee('EN LÍNEA · 10s');
    }

    public function test_connection_indicator_is_hidden_when_disabled_in_config(): void
    {
        config(['cad.show_connection_indicator' => false]);

        $operator = User::factory()->create();
        $operator->assignRole('Operador');

        Livewire::actingAs($operator)
            ->test(ActiveProcedures::class)
            ->assertDontSeeHtml('data-cad-connection-indicator');
    }
}
