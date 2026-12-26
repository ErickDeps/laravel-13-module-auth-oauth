<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use Illuminate\Support\Facades\Password;

class ForgotPasswordController extends Controller
{
    /**
     * Mostrar formulario.
     */
    public function create()
    {
        return view('auth.forgot-password');
    }

    /**
     * Enviar enlace de recuperación.
     */
    public function store(ForgotPasswordRequest $request)
    {
        $status = Password::sendResetLink(
            $request->only('email')
        );

        // Nunca revelamos si el correo existe o no.

        return back()->with([
            'status' => 'Si existe una cuenta asociada a ese correo electrónico, recibirás un enlace para restablecer tu contraseña.',
        ]);
    }
}
