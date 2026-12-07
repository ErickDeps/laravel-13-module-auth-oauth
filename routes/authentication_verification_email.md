
# Implementación de autenticación y verificación de correo electrónico en Laravel 13

## 1. Objetivo

Implementar un sistema de autenticación que permita:

- Registrar usuarios sin verificar inmediatamente su correo.
- Iniciar sesión mediante correo electrónico y contraseña.
- Comprobar si el correo está verificado antes de permitir el acceso.
- Impedir que los usuarios no verificados mantengan una sesión autenticada.
- Evitar que se establezca una cookie Remember Me para usuarios no verificados.
- Mostrar un mensaje cuando el correo no esté verificado.
- Permitir reenviar el correo de verificación.
- Permitir el acceso únicamente después de verificar el correo.

Se utilizarán los mecanismos nativos de Laravel 13, sin modificar `SessionGuard`.

---

## 2. Modelo User

Implementar el contrato `MustVerifyEmail`.

```php
<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'name',
    'email',
    'password',
    'google_id'
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
```

### Explicación

**MustVerifyEmail**

Declara que el modelo implementa el comportamiento de verificación de correo electrónico de Laravel.

Métodos importantes:

- `hasVerifiedEmail()`: comprueba si el correo está verificado.
- `markEmailAsVerified()`: registra la fecha de verificación.
- `sendEmailVerificationNotification()`: envía la notificación.
- `getEmailForVerification()`: obtiene el correo que será verificado.

**Fillable**

No incluimos `email_verified_at` para impedir que se modifique mediante asignación masiva.

**Hidden**

Evita exponer información sensible al serializar el modelo.

**Casts**

- `email_verified_at`: convierte el valor en una fecha.
- `password`: aplica automáticamente el hash de contraseña.

---

## 3. Migración de usuarios

La tabla `users` debe tener una columna `email_verified_at` nullable.

```php
$table->timestamp('email_verified_at')->nullable();
```

El valor inicial será `null`, indicando que el usuario todavía no ha verificado su correo.

No es necesario crear otra migración si la columna ya existe.

---

## 4. LoginController

El inicio de sesión debe comprobar primero las credenciales y después el estado de verificación.

```php
<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    public function authenticate(Request $request)
    {
        $credenciales = $request->validate([
            'email' => ['required', 'lowercase', 'email'],
            'password' => ['required'],
        ]);

        $remember = $request->boolean('remember');

        if (!Auth::attempt($credenciales, $remember)) {

            return back()->withErrors([
                'email' => 'Las credenciales no son correctas.',
            ])->onlyInput('email');
        }

        $user = Auth::user();

        // Comprobar la verificación del correo
        if (!$user->hasVerifiedEmail()) {

            $email = $user->email;

            // Cerrar la autenticación únicamente
            // en el dispositivo actual
            Auth::logoutCurrentDevice();

            // Invalidar la sesión
            $request->session()->invalidate();

            // Regenerar el token CSRF
            $request->session()->regenerateToken();

            return redirect()
                ->route('login')
                ->with('unverified', true)
                ->with('verification_email', $email);
        }

        // Regenerar la sesión del usuario verificado
        $request->session()->regenerate();

        return redirect()->intended(
            route('dashboard')
        );
    }
}
```

### Explicación

**Validación**

Comprueba que el correo tenga formato válido y que la contraseña esté presente.

**Remember Me**

Se utiliza:

```php
$request->boolean('remember');
```

Esto permite obtener correctamente el valor del checkbox.

No debemos confundir el campo `remember` del formulario con el atributo `remember_token` de la base de datos.

**Autenticación**

```php
Auth::attempt($credenciales, $remember);
```

Laravel comprueba las credenciales y establece la autenticación si son correctas.

**Verificación**

```php
$user->hasVerifiedEmail();
```

Comprueba si el usuario ya completó la verificación.

**Rechazo de usuarios no verificados**

```php
Auth::logoutCurrentDevice();
```

Cierra la autenticación del dispositivo actual sin rotar el `remember_token` compartido con otros dispositivos.

Después se invalida la sesión y se regenera el token CSRF.

**Acceso permitido**

Si el correo está verificado, se regenera la sesión y se redirige al dashboard.

---

## 5. Registro de usuarios y evento Registered

Cuando se registra un usuario, debemos emitir el evento `Registered`.

Dentro del RegisterController, después de crear correctamente al usuario:

```php
use Illuminate\Auth\Events\Registered;

// Después de crear correctamente al usuario:

event(new Registered($user));
```

Laravel detectará que el modelo implementa `MustVerifyEmail` y enviará la notificación de verificación mediante el listener correspondiente.

---

## 6. Rutas de verificación

En `routes/web.php`:

```php
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Pantalla informativa
Route::view('/email/verify', 'auth.verify-email')
    ->name('verification.notice');

// Procesar el enlace de verificación
Route::get('/email/verify/{id}/{hash}', function (
    Request $request,
    string $id,
    string $hash
) {
    $user = User::findOrFail($id);

    // Comprobar que el hash corresponde al correo
    if (!hash_equals(
        sha1($user->getEmailForVerification()),
        $hash
    )) {
        abort(403);
    }

    if (!$user->hasVerifiedEmail()) {

        $user->markEmailAsVerified();

        event(new Verified($user));
    }

    return redirect()
        ->route('login')
        ->with(
            'status',
            'Tu correo ha sido verificado. Ya puedes iniciar sesión.'
        );

})->middleware(['signed', 'throttle:6,1'])
  ->name('verification.verify');
```

### Explicación

- `signed`: comprueba que el enlace tenga una firma válida y no haya expirado.
- `findOrFail()`: busca al usuario mediante su identificador.
- `hash_equals()`: comprueba que el hash corresponda al correo electrónico.
- `hasVerifiedEmail()`: evita repetir innecesariamente la verificación.
- `markEmailAsVerified()`: actualiza `email_verified_at`.
- `Verified`: emite el evento de verificación completada.

### ¿Por qué no utilizamos EmailVerificationRequest?

La implementación estándar utiliza esa clase para comprobar que el usuario autenticado coincide con el usuario del enlace.

En nuestra arquitectura no mantenemos una sesión autenticada para usuarios no verificados.

Por eso implementamos la comprobación mediante una URL firmada, sin necesitar una sesión autenticada.

---

## 7. Reenvío del correo de verificación

Como el usuario no permanece autenticado, necesitamos una ruta pública para solicitar nuevamente el correo.

En `routes/web.php`:

```php
use App\Http\Controllers\Auth\VerificationController;

Route::post(
    '/email/verification-notification',
    [VerificationController::class, 'resend']
)->middleware('throttle:6,1')
  ->name('verification.send');
```

Crear `VerificationController`:

```php
<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class VerificationController extends Controller
{
    public function resend(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'lowercase'],
        ]);

        $user = User::where(
            'email',
            $validated['email']
        )->first();

        if ($user && !$user->hasVerifiedEmail()) {

            $user->sendEmailVerificationNotification();
        }

        return redirect()
            ->route('login')
            ->with(
                'status',
                'Si la cuenta existe y necesita verificación, recibirás un correo.'
            );
    }
}
```

### Explicación

1. Se valida el correo recibido.
2. Se busca el usuario.
3. Se comprueba que exista y no esté verificado.
4. Se envía la notificación.
5. Se devuelve un mensaje genérico para evitar revelar si una dirección está registrada.

En producción conviene añadir una limitación adicional por correo electrónico, además de la limitación por IP.

---

## 8. Mostrar el mensaje en la vista de login

En `resources/views/auth/login.blade.php`:

```blade
@if (session('unverified'))

    <div class="alert alert-warning">

        Tu correo electrónico todavía no está verificado.

        Debes verificarlo antes de acceder al sistema.

        <form method="POST"
              action="{{ route('verification.send') }}">

            @csrf

            <input
                type="hidden"
                name="email"
                value="{{ session('verification_email') }}"
            >

            <button type="submit">
                Reenviar correo de verificación
            </button>

        </form>

    </div>

@endif

@if (session('status'))

    <div class="alert alert-success">
        {{ session('status') }}
    </div>

@endif
```

### Explicación

Cuando el controlador detecta que el usuario no verificó su correo, devuelve una variable de sesión llamada `unverified`.

La vista utiliza esa variable para mostrar el mensaje.

También recibe `verification_email`, que permite completar automáticamente el campo oculto del formulario de reenvío.

---

## 9. Proteger el dashboard

Aunque ya comprobamos el correo durante el login, también debemos proteger las rutas privadas.

En `routes/web.php`:

```php
Route::middleware(['auth', 'verified'])->group(function () {

    Route::get('/dashboard', function () {
        return view('dashboard');
    })->name('dashboard');

});
```

### Diferencia entre auth y verified

| Middleware | Responsabilidad |
|---|---|
| auth | Comprueba que el usuario esté autenticado. |
| verified | Comprueba que el correo esté verificado. |

Un usuario puede estar autenticado y no tener su correo verificado.

Por eso son dos responsabilidades diferentes.

---

## 10. Configuración del correo

Para que Laravel pueda enviar las notificaciones debes configurar correctamente el transporte de correo.

Durante el desarrollo puedes utilizar Mailpit para visualizar los mensajes sin enviarlos realmente.

Documentación:

https://laravel.com/docs/13.x/mail

---

## 11. Pruebas de funcionamiento

Antes de considerar terminada la implementación, debes comprobar los siguientes escenarios:

| Escenario | Resultado esperado |
|---|---|
| Usuario verificado + contraseña correcta | Accede al dashboard. |
| Usuario no verificado + contraseña correcta | Regresa al login con un aviso. |
| Usuario no verificado + Remember Me | No conserva autenticación ni cookie persistente en el dispositivo actual. |
| Contraseña incorrecta | Muestra error de credenciales. |
| Enlace de verificación válido | Actualiza `email_verified_at`. |
| Enlace manipulado | Rechaza la solicitud. |
| Enlace expirado | Rechaza la solicitud. |
| Reenvío de verificación | Envía una nueva notificación. |
| Usuario ya verificado | No vuelve a verificar innecesariamente. |

---

## 12. Arquitectura final

El flujo completo de autenticación queda organizado de la siguiente manera:

1. **Registro:** creación del usuario y emisión del evento `Registered`.
2. **Notificación:** Laravel envía el correo de verificación.
3. **Login:** `Auth::attempt()` comprueba las credenciales.
4. **Control de verificación:** `hasVerifiedEmail()` determina si puede continuar.
5. **Rechazo:** `logoutCurrentDevice()` elimina la autenticación del dispositivo actual.
6. **Reenvío:** el usuario puede solicitar nuevamente la notificación.
7. **Verificación:** la URL firmada permite ejecutar `markEmailAsVerified()`.
8. **Acceso:** el usuario inicia sesión normalmente.
9. **Protección:** los middleware `auth` y `verified` protegen las rutas privadas.

---

## 13. Conceptos de Laravel que debes dominar

| Concepto | Qué debes aprender |
|---|---|
| Authenticatable | Modelo de autenticación de Laravel. |
| MustVerifyEmail | Contrato de verificación de correo. |
| Registered | Evento de registro de usuarios. |
| Verified | Evento de verificación completada. |
| Auth::attempt() | Validación de credenciales e inicio de sesión. |
| SessionGuard | Gestión de sesiones y Remember Me. |
| logoutCurrentDevice() | Cierre de sesión sin rotación global del token. |
| Signed URLs | Protección de enlaces temporales. |
| Throttle | Limitación de solicitudes. |
| Middleware auth | Protección de rutas autenticadas. |
| Middleware verified | Protección de rutas que requieren correo verificado. |

### Documentación oficial

- Verificación de correo: https://laravel.com/docs/13.x/verification
- Autenticación: https://laravel.com/docs/13.x/authentication
- Correo: https://laravel.com/docs/13.x/mail
- Middleware: https://laravel.com/docs/13.x/middleware

---

## Conclusión

Esta arquitectura aprovecha los mecanismos nativos de Laravel 13, mantiene separadas las responsabilidades de autenticación y verificación, y permite rechazar usuarios no verificados sin invalidar la autenticación persistente de otros dispositivos.

**Objetivo final:** el usuario únicamente podrá acceder al sistema después de demostrar que tiene acceso a la dirección de correo electrónico con la que se registró.
