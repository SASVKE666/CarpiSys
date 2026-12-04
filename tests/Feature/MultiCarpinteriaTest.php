<?php

namespace Tests\Feature;

use App\Models\InventoryStock;
use App\Models\Item;
use App\Models\Location;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\Workshop;
use App\Support\CurrentWorkshop;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Varias carpinterías en el mismo servidor: cada una ve y modifica solo sus propios datos.
 */
class MultiCarpinteriaTest extends TestCase
{
    use RefreshDatabase;

    private Workshop $a;
    private Workshop $b;

    protected function setUp(): void
    {
        parent::setUp();
        $this->a = Workshop::createWithDefaults('Carpintería A');
        $this->b = Workshop::createWithDefaults('Carpintería B');
    }

    private function admin(Workshop $w): User
    {
        return User::factory()->admin()->create(['workshop_id' => $w->id]);
    }

    /** Crea un artículo con existencia en el almacén "Principal" de la carpintería. */
    private function articulo(Workshop $w, string $sku = 'T-1', float $qty = 10): Item
    {
        return CurrentWorkshop::run($w->id, function () use ($sku, $qty) {
            $item = Item::create(['name' => "Tablero $sku", 'sku' => $sku, 'item_type' => 'materia_prima', 'unit' => 'pieza', 'unit_cost' => 100]);
            InventoryStock::create(['item_id' => $item->id, 'location_id' => Location::where('name', 'Principal')->value('id'), 'quantity' => $qty, 'avg_cost' => 100]);
            return $item;
        });
    }

    public function test_cada_carpinteria_ve_solo_sus_datos(): void
    {
        $itemA = $this->articulo($this->a, 'A-1');
        $itemB = $this->articulo($this->b, 'B-1');

        Auth::login($this->admin($this->a));
        $this->assertSame([$itemA->id], Item::pluck('id')->all());
        $this->assertSame(1, InventoryStock::count());
        $this->assertSame(1, Location::count());

        Auth::login($this->admin($this->b));
        $this->assertSame([$itemB->id], Item::pluck('id')->all());
    }

    public function test_el_tablero_solo_trae_los_datos_de_la_carpinteria(): void
    {
        $this->articulo($this->a, 'A-1');
        $this->articulo($this->a, 'A-2');
        $this->articulo($this->b, 'B-1');
        CurrentWorkshop::run($this->a->id, fn () => WorkOrder::create(['client_name' => 'De A', 'description' => 'Mesa']));

        $this->actingAs($this->admin($this->b))->get('/')->assertOk()
            ->assertInertia(fn (Assert $p) => $p
                ->has('itemsData', 1)->where('itemsData.0.sku', 'B-1')
                ->has('invData', 1)
                ->has('ordersData', 0)
                ->has('locationsData', 1)
                ->where('auth.workshop', 'Carpintería B')
            );
    }

    public function test_las_carpinterias_pueden_repetir_sku_y_numeran_sus_ordenes_por_separado(): void
    {
        $this->articulo($this->a, 'T-1');
        $this->articulo($this->b, 'T-1');

        $otA1 = CurrentWorkshop::run($this->a->id, fn () => WorkOrder::create(['client_name' => 'X', 'description' => 'Mesa']));
        $otA2 = CurrentWorkshop::run($this->a->id, fn () => WorkOrder::create(['client_name' => 'X', 'description' => 'Silla']));
        $otB1 = CurrentWorkshop::run($this->b->id, fn () => WorkOrder::create(['client_name' => 'Y', 'description' => 'Puerta']));

        $this->assertSame(['OT-0001', 'OT-0002', 'OT-0001'], [$otA1->code, $otA2->code, $otB1->code]);
        $this->assertSame(2, Item::withoutGlobalScope('workshop')->where('sku', 'T-1')->count());
    }

    public function test_no_se_puede_usar_un_articulo_de_otra_carpinteria(): void
    {
        $ajeno = $this->articulo($this->a, 'A-1');
        $adminB = $this->admin($this->b);
        $principalB = CurrentWorkshop::run($this->b->id, fn () => Location::where('name', 'Principal')->value('id'));

        $this->actingAs($adminB)
            ->post('/inventory/movement', ['item_id' => $ajeno->id, 'location_id' => $principalB, 'movement_type' => 'salida', 'quantity' => 1])
            ->assertSessionHasErrors('item_id');

        $this->assertEquals(10, InventoryStock::withoutGlobalScope('workshop')->where('item_id', $ajeno->id)->value('quantity'));
    }

    public function test_las_rutas_con_registros_de_otra_carpinteria_dan_404(): void
    {
        $ordenA = CurrentWorkshop::run($this->a->id, fn () => WorkOrder::create(['client_name' => 'X', 'description' => 'Mesa']));
        $usuarioA = $this->admin($this->a);

        $adminB = $this->admin($this->b);
        $this->actingAs($adminB)->put("/work-orders/{$ordenA->id}", ['status' => 'cancelada'])->assertNotFound();
        $this->actingAs($adminB)->put("/users/{$usuarioA->id}", ['is_active' => false])->assertNotFound();

        $this->assertSame('pendiente', $ordenA->fresh()->status);
        $this->assertTrue($usuarioA->fresh()->is_active);
    }

    public function test_lo_que_registra_un_usuario_queda_en_su_carpinteria(): void
    {
        $adminB = $this->admin($this->b);

        $this->actingAs($adminB)->post('/work-orders', ['client_name' => 'Cliente B', 'description' => 'Clóset'])->assertRedirect();
        $this->actingAs($adminB)->post('/users', ['name' => 'Operario B', 'email' => 'opb@example.com', 'password' => 'secreto123', 'role' => 'operario'])->assertRedirect();

        $this->assertSame($this->b->id, WorkOrder::withoutGlobalScope('workshop')->where('client_name', 'Cliente B')->value('workshop_id'));
        $this->assertSame($this->b->id, User::where('email', 'opb@example.com')->value('workshop_id'));
    }

    public function test_el_registro_publico_esta_apagado_por_defecto(): void
    {
        $this->post('/registro', ['workshop' => 'Nueva', 'name' => 'Ana', 'email' => 'ana@example.com', 'password' => 'secreto123', 'password_confirmation' => 'secreto123'])
            ->assertNotFound();
        $this->assertFalse(User::where('email', 'ana@example.com')->exists());
    }

    public function test_el_registro_crea_la_carpinteria_y_su_administrador(): void
    {
        config(['carpisys.registro_abierto' => true]);

        $this->post('/registro', ['workshop' => 'Carpintería Nueva', 'name' => 'Ana', 'email' => 'ana@example.com', 'password' => 'secreto123', 'password_confirmation' => 'secreto123'])
            ->assertRedirect(route('dashboard'));

        $ana = User::where('email', 'ana@example.com')->firstOrFail();
        $this->assertSame('admin', $ana->role);
        $this->assertSame('Carpintería Nueva', $ana->workshop->name);
        $this->assertAuthenticatedAs($ana);
        $this->assertSame(['Principal'], Location::pluck('name')->all());
    }
}
