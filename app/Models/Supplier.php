<?php
namespace App\Models;

use App\Models\Concerns\BelongsToWorkshop;
use Illuminate\Database\Eloquent\Model;

class Supplier extends Model {
    use BelongsToWorkshop;

    protected $fillable = [
        'name',
        'contact',
        'phone',
        'email',
        'address',
        'notes',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function purchaseOrders() { return $this->hasMany(PurchaseOrder::class); }

    public function scopeActive($q) { return $q->where('is_active', true); }
}