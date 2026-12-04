<?php

namespace App\Support;

use App\Models\Item;
use App\Models\Location;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\WorkOrder;
use App\Models\Workshop;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Rules\Unique;

/**
 * Qué carpintería está trabajando ahora.
 *
 * - Con sesión iniciada: la del usuario. Todas las consultas se limitan a ella.
 * - En la terminal, seeders y pruebas (sin sesión): no se filtra, y lo que se crea va a la
 *   carpintería indicada con run(), a la de su registro padre (la orden, el artículo...) o,
 *   en una instalación de un solo taller, a la única carpintería que existe.
 */
final class CurrentWorkshop
{
    private static ?int $forced = null;

    /** Registros padre de los que un registro hijo hereda la carpintería. */
    private const PARENTS = [
        'work_order_id'     => WorkOrder::class,
        'purchase_order_id' => PurchaseOrder::class,
        'item_id'           => Item::class,
        'location_id'       => Location::class,
        'supplier_id'       => Supplier::class,
    ];

    /** ¿Hay que limitar las consultas a una carpintería? */
    public static function scoping(): bool
    {
        return self::$forced !== null || Auth::check();
    }

    /** La carpintería activa, o null si no hay ninguna (o el usuario no tiene). */
    public static function id(): ?int
    {
        if (self::$forced !== null) {
            return self::$forced;
        }

        return Auth::check() ? Auth::user()->workshop_id : null;
    }

    /** Valor para filtrar: un usuario sin carpintería no ve nada (0 no existe). */
    public static function filterId(): int
    {
        return self::id() ?? 0;
    }

    /** Carpintería que se asigna a un registro nuevo que no la trae. */
    public static function idForNew(Model $model): ?int
    {
        if (self::scoping()) {
            return self::id();
        }

        foreach (self::PARENTS as $fk => $class) {
            if ($model->getAttribute($fk) && $model->getTable() !== (new $class)->getTable()) {
                $id = $class::withoutGlobalScope('workshop')->whereKey($model->getAttribute($fk))->value('workshop_id');
                if ($id) {
                    return (int) $id;
                }
            }
        }

        return self::defaultId();
    }

    /**
     * La primera carpintería; si no hay ninguna (instalación nueva de un solo taller) la crea vacía,
     * igual que antes no había almacenes ni categorías hasta cargarlos.
     */
    public static function defaultId(): int
    {
        $id = Workshop::query()->orderBy('id')->value('id');

        return $id ? (int) $id : Workshop::create(['name' => config('carpisys.nombre_taller')])->id;
    }

    /** Ejecuta $callback como si se trabajara dentro de la carpintería $id (terminal, scripts). */
    public static function run(int $id, callable $callback): mixed
    {
        $previous = self::$forced;
        self::$forced = $id;
        try {
            return $callback();
        } finally {
            self::$forced = $previous;
        }
    }

    /** Regla "existe" limitada a la carpintería activa (evita usar ids de otra carpintería). */
    public static function exists(string $table, string $column = 'id'): Exists
    {
        return Rule::exists($table, $column)->where('workshop_id', self::filterId());
    }

    /** Regla "único" dentro de la carpintería activa (dos carpinterías pueden repetir SKU). */
    public static function unique(string $table, string $column): Unique
    {
        return Rule::unique($table, $column)->where('workshop_id', self::filterId());
    }
}
