<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Models\Workshop;
use App\Support\CurrentWorkshop;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Crea una cuenta desde la terminal. Sirve para el primer administrador (no hay
 * registro público) o para recuperar el acceso si se perdió la contraseña del dueño.
 *
 *   php artisan carpisys:crear-usuario --rol=admin
 */
class CrearUsuario extends Command
{
    protected $signature = 'carpisys:crear-usuario
                            {--nombre= : Nombre completo}
                            {--email= : Correo (se usa para iniciar sesión)}
                            {--rol=operario : admin u operario}
                            {--carpinteria= : ID de la carpintería (si el servidor tiene varias)}';

    protected $description = 'Crea un usuario de CarpiSys (o restablece la contraseña si el correo ya existe)';

    public function handle(): int
    {
        $rol = $this->option('rol');
        if (! in_array($rol, User::ROLES, true)) {
            $this->error('El rol debe ser: ' . implode(' u ', User::ROLES));
            return self::FAILURE;
        }

        $email = strtolower($this->option('email') ?: $this->ask('Correo'));
        $user  = User::where('email', $email)->first();

        $nombre = $user?->name ?? ($this->option('nombre') ?: $this->ask('Nombre completo'));
        $clave  = $this->secret('Contraseña (mínimo 8 caracteres)');

        $v = Validator::make(
            ['name' => $nombre, 'email' => $email, 'password' => $clave],
            [
                'name'     => 'required|string|max:255',
                'email'    => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user?->id)],
                'password' => ['required', Password::min(8)],
            ]
        );
        if ($v->fails()) {
            foreach ($v->errors()->all() as $e) {
                $this->error($e);
            }
            return self::FAILURE;
        }

        // Carpintería de la cuenta: la que ya tenía, la indicada, la única que existe o la que se elija.
        $workshopId = $user?->workshop_id;
        if ($this->option('carpinteria')) {
            $workshopId = Workshop::whereKey($this->option('carpinteria'))->value('id');
            if (! $workshopId) {
                $this->error('No existe esa carpintería. Lístalas con: php artisan carpisys:crear-carpinteria');
                return self::FAILURE;
            }
        } elseif (! $workshopId) {
            $workshops = Workshop::orderBy('id')->pluck('name', 'id');
            if ($workshops->count() > 1) {
                $choice = $this->choice('¿De qué carpintería es la cuenta?', $workshops->map(fn ($n, $id) => "{$id}: {$n}")->values()->all());
                $workshopId = (int) strtok($choice, ':');
            } else {
                $workshopId = CurrentWorkshop::defaultId();
            }
        }

        $user ??= new User(['email' => $email]);
        $user->workshop_id       = $workshopId;
        $user->name              = $nombre;
        $user->password          = $clave;
        $user->role              = $rol;
        $user->is_active         = true;
        $user->email_verified_at = now();
        $user->save();

        $this->info("Listo: {$user->email} ({$user->role}) en " . ($user->workshop?->name ?? 'su carpintería') . '.');
        return self::SUCCESS;
    }
}
