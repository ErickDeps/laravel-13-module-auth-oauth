<?php

namespace App\Http\Controllers\Auth;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Throwable;
use Illuminate\Support\Str;
use App\Http\Controllers\Controller;

class GoogleController extends Controller
{
    public function redirect()
    {
        return Socialite::driver('google')->redirect();
    }

    public function callback()
    {
        try {
            $googleUser = Socialite::driver('google')->user();

            // Solo permitir correos verificados por google
            if(!($googleUser->user['email_verified'] ?? false)) {
                abort(403, 'Tu correo de Google no está verificado');
            }

            // Buscar primero por el identificador de Google en la tabla usuarios
            $user = User::where('google_id', $googleUser->getId())->first();

            if(!$user) {
                // Si ya existe el correo, vincular la cuenta
                $user = User::where('email', $googleUser->getEmail())->first();
                if($user) {
                    $user->email_verified_at = now();
                    $user->google_id = $googleUser->id;
                    $user->save();
                } else {
                    // Registrar un usuario nuevo
                    $user = User::create([
                        'name' => $googleUser->name,
                        'email' => $googleUser->email,
                        'email_verified_at' => now(),
                        'password' => bcrypt(Str::random(32)),
                        'google_id' => $googleUser->id,
                    ]);
                }
            }
            // Iniciar sesión
            Auth::login($user);
            // Regenerar la sesión
            request()->session()->regenerate();
            return redirect()->intended('/dashboard');
        } catch(InvalidStateException $e) {
            return redirect('/')
                ->with('error', 'La solicitud de autenticación expiró o no es válida');
        } catch(Throwable $e) {
            report($e);
            return redirect('/')
                ->with('error', 'No fue posible completar la autenticación con Google');
        }
    }
}
