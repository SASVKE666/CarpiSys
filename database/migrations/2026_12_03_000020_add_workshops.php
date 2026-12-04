<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Varias carpinterías en un mismo servidor: cada tabla de datos lleva la carpintería dueña.
 *
 * En una instalación que ya tenía datos se crea una carpintería (CARPISYS_TALLER) y todo lo
 * existente queda a su nombre, así que el taller sigue viendo exactamente lo mismo.
 */
return new class extends Migration
{
    private const TABLES = [
        'users', 'categories', 'locations', 'suppliers', 'items', 'inventory_stocks',
        'inventory_movements', 'work_orders', 'work_order_materials', 'work_order_estimates',
        'labor_records', 'overhead_rates', 'idle_time_records', 'purchase_orders', 'purchase_order_items',
    ];

    /** Columnas que eran únicas en todo el sistema y ahora lo son dentro de cada carpintería. */
    private const UNIQUES = [
        'work_orders'     => 'code',
        'purchase_orders' => 'code',
        'categories'      => 'name',
        'locations'       => 'name',
        'items'           => 'sku',
    ];

    public function up(): void
    {
        Schema::create('workshops', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->timestamps();
        });

        foreach (self::TABLES as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->unsignedBigInteger('workshop_id')->nullable()->index();
            });
        }

        $hasData = false;
        foreach (self::TABLES as $name) {
            if (DB::table($name)->exists()) {
                $hasData = true;
                break;
            }
        }

        if ($hasData) {
            $id = DB::table('workshops')->insertGetId([
                'name'       => config('carpisys.nombre_taller', 'Mi carpintería'),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            foreach (self::TABLES as $name) {
                DB::table($name)->update(['workshop_id' => $id]);
            }
        }

        foreach (self::UNIQUES as $name => $column) {
            Schema::table($name, function (Blueprint $table) use ($column) {
                $table->dropUnique([$column]);
                $table->unique(['workshop_id', $column]);
            });
        }
    }

    public function down(): void
    {
        foreach (self::UNIQUES as $name => $column) {
            Schema::table($name, function (Blueprint $table) use ($column) {
                $table->dropUnique(['workshop_id', $column]);
                $table->unique([$column]);
            });
        }

        foreach (self::TABLES as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropIndex(['workshop_id']);
                $table->dropColumn('workshop_id');
            });
        }

        Schema::dropIfExists('workshops');
    }
};
