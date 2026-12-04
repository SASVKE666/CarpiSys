<?php
namespace App\Models;

use App\Models\Concerns\BelongsToWorkshop;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Category extends Model {
    use BelongsToWorkshop;

    protected $fillable = ['name','description'];
    public function items() { return $this->hasMany(Item::class); }
}