<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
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

    public function store(RegisterRequest $request): RedirectResponse {

        $user = User::where('email', $request->email)->first();

        // Validar si el usuario ya existe
        if($user) {
            return redirect()->back()->withErrors([
                'email' => 'Ya existe un usuario registrado con ese correo'
            ])->withInput();
        }

        // Crear usuario
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => $request->password,
        ]);

        // disparar evento de registro (útil para verificar correo)
        event(new Registered($user));

        // Redirigir al usuario al login
        return back()->with('status', '¡Tu cuenta ha sido creada! Se ha enviado un enlace de verificación a tu correo electrónico, por favor revisa tu bandeja de entrada para activar tu cuenta.');

    }
}
