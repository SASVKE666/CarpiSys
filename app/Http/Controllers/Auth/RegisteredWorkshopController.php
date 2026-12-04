<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Workshop;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Alta de una carpintería nueva en un servidor compartido: crea la carpintería y su primer
 * administrador, que después da de alta a sus operarios desde /users. Solo existe si
 * CARPISYS_REGISTRO_ABIERTO=true; en el servidor de un solo taller responde 404.
 */
class RegisteredWorkshopController extends Controller
{
    public function create(): Response
    {
        abort_unless(config('carpisys.registro_abierto'), 404);

        return Inertia::render('Auth/RegisterWorkshop');
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(config('carpisys.registro_abierto'), 404);

        $data = $request->validate([
            'workshop' => 'required|string|max:150',
            'name'     => 'required|string|max:255',
            'email'    => 'required|string|lowercase|email|max:255|unique:users,email',
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $user = DB::transaction(function () use ($data) {
            $workshop = Workshop::createWithDefaults($data['workshop']);

            $user = new User([
                'name'     => $data['name'],
                'email'    => $data['email'],
                'password' => $data['password'],
            ]);
            $user->role              = User::ROLE_ADMIN;
            $user->is_active         = true;
            $user->email_verified_at = now();
            $user->workshop_id       = $workshop->id;
            $user->save();

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('success', 'Carpintería registrada. Ya puedes dar de alta a tus operarios en Usuarios.');
    }
}
