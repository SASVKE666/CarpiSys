<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Una carpintería. Cada usuario pertenece a una y solo ve los datos de la suya
 * (ver Concerns\BelongsToWorkshop). En el taller con una sola carpintería todo
 * funciona igual que antes.
 */
class Workshop extends Model
{
    protected $fillable = ['name'];

    /** Ubicaciones y categorías con las que arranca una carpintería nueva (no hay pantalla para crearlas). */
    public const DEFAULT_LOCATIONS = [
        ['name' => 'Principal', 'description' => 'Almacén principal del taller'],
    ];

    public const DEFAULT_CATEGORIES = [
        'Tableros', 'Madera Sólida', 'Herrajes', 'Acabados', 'Adhesivos',
        'Abrasivos', 'Tornillería', 'Herramientas', 'Consumibles Varios',
    ];

    public function users() { return $this->hasMany(User::class); }

    /** Crea la carpintería con su almacén y categorías básicas. */
    public static function createWithDefaults(string $name): self
    {
        return DB::transaction(function () use ($name) {
            $workshop = static::create(['name' => $name]);

            foreach (self::DEFAULT_LOCATIONS as $loc) {
                $location = new Location($loc + ['is_active' => true]);
                $location->workshop_id = $workshop->id;
                $location->save();
            }
            foreach (self::DEFAULT_CATEGORIES as $cat) {
                $category = new Category(['name' => $cat]);
                $category->workshop_id = $workshop->id;
                $category->save();
            }

            return $workshop;
        });
    }
}
