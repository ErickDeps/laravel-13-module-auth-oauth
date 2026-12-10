<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function index(): View
    {
        // PLACEHOLDER:
        // Evaluar si necesitas enviar información adicional
        // a la vista del formulario de login.

        return view('auth.login');
    }

    public function authenticate(Request $request)
    {
        // PLACEHOLDER:
        // Evaluar si necesitas implementar una validación
        // más específica para los datos recibidos.

        $credenciales = $request->validate([
            'email' => ['required', 'lowercase', 'email'],
            'password' => ['required'],
        ]);

        // PLACEHOLDER:
        // Evaluar si el usuario debe decidir si quiere
        // mantener su sesión iniciada (Remember Me).

        $remember = $request->boolean('remember');

        // PLACEHOLDER:
        // Implementar limitación de intentos de inicio
        // de sesión (Rate Limiting).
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

            // PLACEHOLDER:
            // Evaluar si necesitas redirigir al usuario
            // a una ruta anterior o a una ruta específica
            // según sus permisos.

            return redirect()->intended(route('dashboard'));
        }

        // PLACEHOLDER:
        // Registrar el intento fallido de autenticación
        // y evaluar si se alcanzó el límite permitido.

        return back()->withErrors([
            'email' => 'Las credenciales no son correctas'
        ])->withInput();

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

        // PLACEHOLDER:
        // Si utilizas otros mecanismos de autenticación,
        // como sesiones en varios dispositivos, evaluar
        // cómo deben gestionarse al cerrar sesión.

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        // PLACEHOLDER:
        // Verificar que la ruta de logout esté protegida
        // correctamente y que la petición sea POST.

        return redirect()->route('login');
    }
}
