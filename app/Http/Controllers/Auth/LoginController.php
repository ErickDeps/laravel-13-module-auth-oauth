<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function index(): View
    {

        return view('auth.login');
    }

    public function authenticate(Request $request)
    {
        $credenciales = $request->validate([
            'email' => ['required', 'lowercase', 'email'],
            'password' => ['required'],
        ]);

        $remember = $request->boolean('remember');

        // PLACEHOLDER:
        // Implementar limitación de intentos de inicio
        // de sesión (Rate Limiting).

        $key = strtolower($request->email) . '|' . $request->ip();
        $maxIntentos = 5;

        if(RateLimiter::tooManyAttempts($key, $maxIntentos)) {
            $seconds = RateLimiter::availableIn($key);

            throw ValidationException::withMessages([
                'email' => ["Demasiados intentos. Intenta nuevamente en {$seconds} segundos"]
            ]);
        }
        //
        // Considerar también:
        // - Intentos fallidos consecutivos.
        // - Tiempo de espera entre intentos.
        // - Identificación del usuario que realiza los intentos.

        if(Auth::attempt($credenciales, $remember)) {

            // PLACEHOLDER:
            // Limpiar el registro de intentos fallidos
            // después de una autenticación exitosa.

            $user = Auth::user();

            // Validar que el correo fue verificado
            if(!$user->hasVerifiedEmail()) {
                $email = $user->email;
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')->with('unverified', true)->with('verification_email', $email);
            }

            $request->session()->regenerate();

            return redirect()->intended(route('dashboard'));
        }

        // PLACEHOLDER:
        // Registrar el intento fallido de autenticación
        // y evaluar si se alcanzó el límite permitido.
        RateLimiter::increment($key, decaySeconds: 300);

        $remaining = RateLimiter::remaining($key, $maxIntentos);

        throw ValidationException::withMessages([
            'password' => ["Contraseña incorrecta, te quedan {$remaining} intentos"]
        ]);

        return back()->withErrors([
            'email' => 'Las credenciales no son correctas'
        ])->onlyInput('email');

        // PLACEHOLDER:
        // Revisar qué información del formulario debe
        // conservarse después de un error.
    }


    public function destroy(Request $request): RedirectResponse
    {
        // PLACEHOLDER:
        // Evaluar si el usuario tiene una sesión autenticada
        // antes de ejecutar el cierre de sesión.

        Auth::logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
