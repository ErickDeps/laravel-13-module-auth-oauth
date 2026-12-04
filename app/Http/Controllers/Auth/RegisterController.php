<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse {

        // Validar datos
        $datos = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'lowercase'],
            'password' => ['required', 'confirmed', Password::defaults()]
        ]);

        $user = User::where('email', $datos['email'])->first();

        // Validar si el usuario ya existe
        if($user) {
            return redirect()->back()->withErrors([
                'email' => 'Ya existe un usuario registrado con ese correo'
            ])->withInput();
        }

        // Crear usuario
        $user = User::create([
            'name' => $datos['name'],
            'email' => $datos['email'],
            'password' => $datos['password']
        ]);

        // disparar evento de registro (útil para verificar correo)
        event(new Registered($user));

        // Redirigir al usuario al login
        return redirect()->route('login');

    }
}
