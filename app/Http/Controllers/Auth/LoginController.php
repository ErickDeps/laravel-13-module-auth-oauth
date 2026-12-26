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
        // 1. Validar credenciales
        $credentials = $request->validate([
            'email' => ['required', 'lowercase', 'email'],
            'password' => ['required'],
        ]);

        $remember = $request->boolean('remember');

        // 2. Configurar identificadores y límites
        $email = strtolower($credentials['email']);
        $ip = $request->ip();

        $key = $email . '|' . $ip;
        $emailKey = $email;

        $maxAttempts = 5;  // por email y por IP
        $maxEmailAttempts = 10; // por correo
        $decaySeconds = 300; // 5 minutos

        // 3. Comprobar si se alcanzó algún límite
        if (RateLimiter::tooManyAttempts($key, $maxAttempts) || RateLimiter::tooManyAttempts($emailKey, $maxEmailAttempts)) {
            $seconds = max(RateLimiter::availableIn($key), RateLimiter::availableIn($emailKey)); // Tiempo desde que se realizó un intento fallido en cualquiera de las 2 claves.

            throw ValidationException::withMessages([
                'email' => ["Demasiados intentos. Intenta nuevamente en {$seconds} segundos."],
            ]);
        }

        // 4. Intentar autenticar
        if (Auth::attempt($credentials, $remember)) {
            // Limpiar los contadores de intentos fallidos
            RateLimiter::clear($key);
            RateLimiter::clear($emailKey);

            $user = Auth::user();

            // Comprobar si el correo está verificado
            if (!$user->hasVerifiedEmail()) {
                $email = $user->email;

                Auth::logout();

                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')->with('unverified', true)->with('verification_email', $email);
            }

            // Regenerar sesión después de autenticar
            $request->session()->regenerate();

            return redirect()->intended(route('dashboard'));
        }

        // 5. Registrar los intentos fallidos
        RateLimiter::increment($key, decaySeconds: $decaySeconds);
        RateLimiter::increment($emailKey, decaySeconds: $decaySeconds);

        // 6. Calcular los intentos restantes
        $remaining = min(RateLimiter::remaining($key, $maxAttempts), RateLimiter::remaining($emailKey, $maxEmailAttempts));

        // 7. Mostrar mensaje según los intentos restantes
        if ($remaining === 0) {
            $seconds = max(RateLimiter::availableIn($key), RateLimiter::availableIn($emailKey));

            throw ValidationException::withMessages([
                'email' => ["Has agotado tus intentos. Intenta nuevamente en {$seconds} segundos."],
            ]);
        }

        throw ValidationException::withMessages([
            'password' => [$remaining === 1 ? 'Contraseña incorrecta. Te queda 1 intento.' : "Contraseña incorrecta. Te quedan {$remaining} intentos."],
        ]);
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
