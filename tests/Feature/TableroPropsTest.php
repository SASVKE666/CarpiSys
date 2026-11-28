<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}
