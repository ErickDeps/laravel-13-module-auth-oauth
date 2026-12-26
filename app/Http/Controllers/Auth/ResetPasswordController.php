<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ResetPasswordRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;

class ResetPasswordController extends Controller
{
    /**
     * Mostrar formulario de nueva contraseña.
     */
    public function edit(string $token)
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => request()->email,
        ]);
    }

    /**
     * Actualizar contraseña.
     */
    public function update(ResetPasswordRequest $request)
    {
        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),

            function ($user, $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                ]);

                $user->save();
            },
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('login')->with('status', 'Tu contraseña fue actualizada correctamente. Ya puedes iniciar sesión.');
        }

        return back()
            ->withInput()
            ->withErrors([
                'email' => __($status),
            ]);
    }
}
