<?php

namespace App\Console\Commands;

use App\Models\Workshop;
use Illuminate\Console\Command;

/**
 * Da de alta una carpintería en el servidor (con su almacén "Principal" y categorías básicas).
 * Después se le crea su administrador:
 *
 *   php artisan carpisys:crear-carpinteria "Carpintería López"
 *   php artisan carpisys:crear-usuario --rol=admin --carpinteria=2
 *
 * Sin argumentos lista las carpinterías que ya existen.
 */
class CrearCarpinteria extends Command
{
    protected $signature = 'carpisys:crear-carpinteria {nombre? : Nombre de la carpintería}';

    protected $description = 'Crea una carpintería nueva (o lista las existentes si no se da nombre)';

    public function handle(): int
    {
        $nombre = trim((string) $this->argument('nombre'));

        if ($nombre === '') {
            $this->table(['ID', 'Carpintería', 'Usuarios'], Workshop::withCount('users')->orderBy('id')->get()
                ->map(fn ($w) => [$w->id, $w->name, $w->users_count]));
            return self::SUCCESS;
        }

        $workshop = Workshop::createWithDefaults(mb_substr($nombre, 0, 150));
        $this->info("Listo: carpintería #{$workshop->id} \"{$workshop->name}\".");
        $this->line("Crea su administrador con: php artisan carpisys:crear-usuario --rol=admin --carpinteria={$workshop->id}");

        return self::SUCCESS;
    }
}
