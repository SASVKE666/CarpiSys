<?php

namespace App\Models\Concerns;

use App\Models\Workshop;
use App\Support\CurrentWorkshop;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Separa los datos por carpintería: con sesión iniciada, toda consulta del modelo se limita a la
 * carpintería del usuario (también la búsqueda por id de las rutas, que da 404 si el registro es
 * de otra), y todo registro nuevo se guarda a nombre de ella.
 */
trait BelongsToWorkshop
{
    public static function bootBelongsToWorkshop(): void
    {
        static::addGlobalScope('workshop', function (Builder $query) {
            if (CurrentWorkshop::scoping()) {
                $query->where($query->qualifyColumn('workshop_id'), CurrentWorkshop::filterId());
            }
        });

        static::creating(function (Model $model) {
            if (empty($model->workshop_id)) {
                $model->workshop_id = CurrentWorkshop::idForNew($model);
            }
        });
    }

    public function workshop()
    {
        return $this->belongsTo(Workshop::class);
    }
}
