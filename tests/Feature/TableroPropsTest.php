<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * El tablero (resources/js/Pages/Dashboard.jsx) lee todos sus datos de las props de Inertia.
 * Si el controlador deja de enviar alguna, la pantalla correspondiente se rompe sin avisar;
 * esta prueba falla en cuanto eso pase (por ejemplo, tras un merge mal resuelto).
 */
class TableroPropsTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_administrador_recibe_todas_las_props_del_tablero(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get('/')->assertOk()
            ->assertInertia(fn (Assert $p) => $p
                ->component('Dashboard')
                ->has('itemsData')->has('invData')->has('ordersData')
                ->has('purchasesData')->has('suppliersData')
                ->has('movementsData')
                ->has('categoriesData')->has('locationsData')
                ->has('myHoursToday')
                ->has('weeklyMovements')->has('dailyMovements')->has('varianceSummary')
                ->has('networkData.urls')->has('networkData.currentUrl')->has('networkData.isLocalhost')
            );
    }

    public function test_el_operario_recibe_el_tablero_sin_los_reportes_del_administrador(): void
    {
        $this->actingAs(User::factory()->operario()->create())->get('/')->assertOk()
            ->assertInertia(fn (Assert $p) => $p
                ->component('Dashboard')
                ->has('itemsData')->has('invData')->has('ordersData')
                ->has('movementsData')->has('myHoursToday')
                ->where('weeklyMovements', null)
                ->where('dailyMovements', null)
                ->where('varianceSummary', null)
            );
    }

    public function test_el_tablero_informa_la_direccion_vigente_del_tunel(): void
    {
        Http::fake(['127.0.0.1:*/quicktunnel' => Http::response(['hostname' => 'nuevo-tunel.trycloudflare.com'])]);

        $this->actingAs(User::factory()->admin()->create())->get('http://127.0.0.1:8000/')->assertOk()
            ->assertInertia(fn (Assert $p) => $p->where('networkData.tunnelUrl', 'https://nuevo-tunel.trycloudflare.com'));
    }

    public function test_si_entran_por_el_tunel_esa_es_la_direccion_sin_preguntar_a_cloudflared(): void
    {
        Http::fake();

        $this->actingAs(User::factory()->admin()->create())->get('https://abc-def.trycloudflare.com/')->assertOk()
            ->assertInertia(fn (Assert $p) => $p->where('networkData.tunnelUrl', 'https://abc-def.trycloudflare.com'));

        Http::assertNothingSent();
    }

    public function test_una_respuesta_rara_de_cloudflared_no_genera_direccion(): void
    {
        Http::fake(['127.0.0.1:*/quicktunnel' => Http::response(['hostname' => 'evil.com'])]);

        $this->actingAs(User::factory()->admin()->create())->get('http://127.0.0.1:8000/')->assertOk()
            ->assertInertia(fn (Assert $p) => $p->where('networkData.tunnelUrl', null));
    }
}
