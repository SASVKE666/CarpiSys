<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Red WiFi propia (scripts\iniciar-sin-internet.bat): Acceso Móvil recibe el nombre de la red
 * para el QR de conexión; la clave solo llega al administrador.
 */
class RedPropiaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.red_propia.nombre' => 'CarpiSys', 'services.red_propia.clave' => 'clave12345']);
    }

    public function test_el_administrador_recibe_la_red_y_su_clave(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get('/')->assertOk()
            ->assertInertia(fn (Assert $p) => $p
                ->where('networkData.hotspot.ssid', 'CarpiSys')
                ->where('networkData.hotspot.password', 'clave12345')
                ->has('networkData.hotspot.url')
            );
    }

    public function test_el_operario_no_recibe_la_clave(): void
    {
        $this->actingAs(User::factory()->operario()->create())->get('/')->assertOk()
            ->assertInertia(fn (Assert $p) => $p
                ->where('networkData.hotspot.ssid', 'CarpiSys')
                ->where('networkData.hotspot.password', null)
            );
    }

    public function test_sin_red_configurada_no_se_envia_nada(): void
    {
        config(['services.red_propia.nombre' => null]);

        $this->actingAs(User::factory()->admin()->create())->get('/')->assertOk()
            ->assertInertia(fn (Assert $p) => $p->where('networkData.hotspot', null));
    }
}
