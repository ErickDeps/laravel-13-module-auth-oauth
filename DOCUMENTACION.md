# Manual técnico del proyecto

## 1. Objetivo y alcance

Este proyecto es una aplicación Laravel 13 de autenticación web. Implementa:

- Registro con correo y contraseña.
- Login con correo y contraseña.
- Verificación obligatoria del correo.
- Reenvío de la notificación de verificación.
- Inicio de sesión con Google mediante Socialite.
- Dashboard protegido.
- Cierre de sesión.

No es una aplicación de roles, permisos, API, recuperación de contraseña ni administración de perfiles. Las rutas existentes son rutas web y utilizan sesiones.

Este documento describe el comportamiento real del código actual. Las notas antiguas de `authentication_verification_email.md` son una guía de implementación, pero no siempre coinciden con el código.

## 2. Estado observado del proyecto

- Laravel: 13.45.0.
- PHP: 8.3.33.
- Base de datos del entorno actual: MySQL, según `php artisan about`.
- Sesiones, caché y cola: almacenamiento en base de datos.
- Correo del entorno actual: SMTP.
- Migraciones: las cuatro migraciones están marcadas como ejecutadas.
- Pruebas: 1 prueba pasa y 1 falla.
- La prueba de características falla porque espera HTTP 200 en `/`, pero la ruta real devuelve una redirección HTTP 302.

Los valores reales de `.env` no se incluyen aquí por seguridad. El archivo `.env.example` describe otro entorno de referencia: SQLite y correo `log`.

## 3. Arquitectura general

La petición entra por `public/index.php`, que carga `bootstrap/app.php`. El bootstrap registra:

- Rutas web: `routes/web.php`.
- Comandos: `routes/console.php`.
- Health check: `/up`.
- Detección de respuestas JSON para rutas `api/*` o peticiones que esperan JSON.

La aplicación usa el guard `web`, respaldado por sesiones y el modelo `App\Models\User`.

El flujo principal es:

1. El usuario se registra.
2. Se crea el usuario con `email_verified_at = null`.
3. Se dispara el evento `Registered`.
4. Laravel envía una notificación de verificación.
5. El usuario abre el enlace firmado.
6. Se marca `email_verified_at`.
7. El usuario inicia sesión.
8. El middleware `verified` permite entrar al dashboard.

El login con Google sigue otro flujo:

1. Se redirige a Google.
2. Google devuelve el usuario al callback.
3. Se busca por `google_id`.
4. Si no existe, se busca por correo y se vincula.
5. Si tampoco existe, se crea el usuario.
6. Se inicia sesión y se regenera la sesión.

## 4. Rutas y responsabilidades

Todas las rutas funcionales están en `routes/web.php`.

| Ruta | Método | Middleware | Acción |
|---|---|---|---|
| `/` | GET | Ninguno | Decide entre login, verificación y dashboard |
| `/register` | GET | `guest` | Muestra registro |
| `/register` | POST | `guest` | Crea usuario |
| `/login` | GET | `guest` | Muestra login |
| `/login` | POST | `guest` | Comprueba credenciales |
| `/auth/google` | GET | `guest` | Redirige a Google |
| `/auth/google/callback` | GET | `guest` | Procesa respuesta de Google |
| `/dashboard` | GET | `auth`, `verified` | Muestra dashboard |
| `/logout` | POST | `auth`, `verified` | Cierra sesión |
| `/email/verify` | GET | Ninguno | Debe mostrar aviso de verificación |
| `/email/verify/{id}/{hash}` | GET | `signed`, `throttle:6,1` | Verifica el correo |
| `/email/verification-notification` | POST | `throttle:6,1` | Reenvía verificación |

El middleware `auth` exige sesión autenticada. El middleware `verified` exige `email_verified_at` con valor.

### Ruta raíz `/`

La ruta raíz:

- Redirige a login si no hay sesión.
- Redirige a `verification.notice` si hay sesión pero el correo no está verificado.
- Redirige a dashboard si el correo está verificado.

No renderiza `resources/views/welcome.blade.php`. Esa vista pertenece al template estándar de Laravel y no se usa en el flujo actual.

## 5. Modelo `User`

Archivo: `app/Models/User.php`.

El modelo:

- Hereda de `Authenticatable`.
- Implementa `MustVerifyEmail`.
- Usa `HasFactory` y `Notifiable`.
- Declara `name`, `email`, `password` y `google_id` como asignables masivamente.
- Oculta `password` y `remember_token` al serializar.
- Convierte `email_verified_at` a fecha.
- Convierte `password` a hash automáticamente.

Métodos heredados relevantes:

- `hasVerifiedEmail()`: indica si el correo está verificado.
- `markEmailAsVerified()`: guarda `email_verified_at`.
- `sendEmailVerificationNotification()`: envía el correo.
- `getEmailForVerification()`: devuelve el correo usado en el enlace.

`email_verified_at` no está en `Fillable` de manera intencionada. Esto evita que un cliente pueda enviarlo en una petición y marcarse como verificado.

## 6. Base de datos

### Tabla `users`

La migración inicial crea:

- `id`.
- `name`.
- `email` único.
- `email_verified_at` nullable.
- `password`.
- `remember_token`.
- `created_at` y `updated_at`.

### Google

La migración `2026_12_04_223217_add_google_id_to_users_table.php` añade:

- `google_id` nullable y único.

### Tablas auxiliares

- `password_reset_tokens`: soporte de broker de reset, aunque no hay rutas ni vistas de reset.
- `sessions`: sesiones almacenadas en base de datos.
- `cache` y `cache_locks`: caché de base de datos.
- `jobs`, `job_batches` y `failed_jobs`: cola de base de datos.

### Factory y seeder

`database/factories/UserFactory.php` crea usuarios verificados por defecto y ofrece el estado `unverified()`.

`database/seeders/DatabaseSeeder.php` crea `test@example.com` con la contraseña por defecto `password` de la factory. Ese usuario queda verificado.

## 7. Registro local

Archivo: `app/Http/Controllers/Auth/RegisterController.php`.

El formulario envía:

- `name`.
- `email`.
- `password`.
- `password_confirmation`.

Validaciones:

- Nombre requerido, texto y máximo 255 caracteres.
- Correo requerido, válido, máximo 255 y completamente minúsculo.
- Contraseña requerida, confirmada y conforme a `Password::defaults()`.

Antes de crear, el controlador busca si el correo ya existe. Si existe, devuelve error. Si no existe, crea el usuario y dispara `Registered`.

El evento `Registered` permite a Laravel enviar la notificación de verificación. Después, el usuario es enviado al login.

Caso de uso esperado:

1. Registrar correo nuevo.
2. Recibir correo de verificación.
3. Abrir enlace.
4. Iniciar sesión.

Limitación: el registro no muestra un mensaje de éxito. Solo redirige al login.

## 8. Login local

Archivo: `app/Http/Controllers/Auth/LoginController.php`.

El formulario envía correo, contraseña y checkbox `remember`.

El controlador:

1. Valida correo y contraseña.
2. Convierte `remember` a booleano.
3. Ejecuta `Auth::attempt()`.
4. Si falla, devuelve error de credenciales.
5. Si funciona, obtiene el usuario.
6. Comprueba `hasVerifiedEmail()`.
7. Si no está verificado, cierra sesión, invalida la sesión y muestra el aviso de reenvío.
8. Si está verificado, regenera la sesión y redirige al dashboard.

El parámetro `remember` permite conservar la sesión mediante cookie persistente.

El cierre de sesión de `destroy()`:

1. Ejecuta `Auth::logout()`.
2. Invalida la sesión.
3. Regenera el token CSRF.
4. Redirige al login.

## 9. Verificación del correo

Archivo: `app/Http/Controllers/Auth/VerificationController.php`.

El enlace generado por Laravel tiene esta forma:

`/email/verify/{id}/{hash}?expires=...&signature=...`

El controlador:

1. Busca el usuario por ID.
2. Calcula el SHA-1 del correo con `getEmailForVerification()`.
3. Compara el hash con `hash_equals()`.
4. Si no está verificado, ejecuta `markEmailAsVerified()`.
5. Dispara el evento `Verified`.
6. Redirige al login con estado de éxito.

El middleware `signed` valida firma y expiración. El middleware `throttle:6,1` permite como máximo seis solicitudes por minuto por IP.

El reenvío:

1. Valida un correo.
2. Busca al usuario.
3. Si existe y no está verificado, envía la notificación.
4. Devuelve siempre un mensaje genérico.

El mensaje genérico evita revelar si una dirección está registrada.

## 10. Google OAuth

Archivo: `app/Http/Controllers/Auth/GoogleController.php`.

El flujo usa Laravel Socialite con el driver `google`.

Configuración en `config/services.php`:

- `GOOGLE_CLIENT_ID`.
- `GOOGLE_CLIENT_SECRET`.
- `GOOGLE_REDIRECT_URI`.

El callback verifica `email_verified` en la respuesta de Google. Si no está verificado, devuelve 403.

Luego busca el usuario:

1. Primero por `google_id`.
2. Si no existe, por correo.
3. Si existe por correo, vincula `google_id` y marca el correo como verificado.
4. Si no existe, crea un usuario nuevo.

El usuario nuevo recibe una contraseña aleatoria porque el acceso principal es Google.

Después de encontrar o crear el usuario:

- Se inicia sesión.
- Se regenera la sesión.
- Se redirige al dashboard.

Los errores de estado inválido deben mostrar un mensaje específico. Los demás errores se registran y muestran un mensaje genérico.

## 11. Dashboard y logout

Archivo: `app/Http/Controllers/Admin/DashboardController.php`.

El dashboard obtiene `Auth::user()->name` y envía ese nombre a `resources/views/admin/dashboard.blade.php`.

La vista muestra:

- Nombre del usuario.
- Formulario de cierre de sesión.

El logout está protegido por `auth` y `verified`, por lo que solo usuarios autenticados y verificados deberían llegar a él.

## 12. Vistas

### Login

Archivo: `resources/views/auth/login.blade.php`.

Incluye:

- Formulario de correo y contraseña.
- Checkbox `remember`.
- Botón de Google.
- Enlace a registro.
- Errores de validación.
- Mensajes de estado.
- Aviso de correo no verificado.
- Formulario oculto para reenviar verificación.

### Registro

Archivo: `resources/views/auth/register.blade.php`.

Incluye los campos de nombre, correo, contraseña y confirmación. Muestra errores por campo.

### Dashboard

Archivo: `resources/views/admin/dashboard.blade.php`.

Muestra el nombre y el formulario de logout.

### Vista de verificación

La ruta `verification.notice` intenta cargar `resources/views/auth/verify-email.blade.php`, pero ese archivo no existe.

### Welcome

`resources/views/welcome.blade.php` es el template estándar de Laravel. No forma parte del flujo actual.

## 13. Frontend y assets

- `resources/css/app.css` importa Tailwind CSS 4.
- `resources/js/app.js` está vacío.
- `vite.config.js` registra Laravel Vite, Tailwind y la fuente Instrument Sans.
- `package.json` usa Vite 8 y Tailwind 4.
- Las vistas de autenticación son HTML simple y no usan el CSS de Tailwind.

El comando `npm run dev` inicia Vite. `npm run build` genera los assets de producción.

## 14. Configuración de infraestructura

### Aplicación

`config/app.php` define nombre, entorno, debug, URL, zona horaria y locale. El locale por defecto es `en`, aunque la interfaz está escrita en español.

### Autenticación

`config/auth.php` define:

- Guard `web` con sesión.
- Provider Eloquent sobre `App\Models\User`.
- Broker `users`.
- Tabla `password_reset_tokens`.

No hay rutas de recuperación de contraseña implementadas.

### Correo

`config/mail.php` permite SMTP, log, array y otros transportes. `AppServiceProvider` personaliza el asunto y el contenido de la notificación `VerifyEmail`.

`MAIL_MAILER=log` en `.env.example` permite probar sin envío real. El entorno actual usa SMTP.

### Sesiones

`config/session.php` usa almacenamiento en base de datos por defecto. La tabla `sessions` está creada por la migración inicial.

### Caché y cola

`config/cache.php` usa caché de base de datos por defecto.

`config/queue.php` usa cola de base de datos por defecto. La notificación de verificación no se declara como cola, por lo que el envío se realiza de forma síncrona.

### Archivos

`config/filesystems.php` define discos `local`, `public` y `s3`. El proyecto actual no usa almacenamiento de archivos.

### Logging

`config/logging.php` usa el canal `stack`, que por defecto escribe en `storage/logs/laravel.log`.

## 15. Casos de uso principales

### Registro y verificación

1. Abrir `/register`.
2. Crear usuario nuevo.
3. Revisar el correo o el transporte configurado.
4. Abrir el enlace firmado.
5. Confirmar que `email_verified_at` fue actualizado.
6. Iniciar sesión.

Resultado esperado: acceso a `/dashboard`.

### Login con correo no verificado

1. Registrar usuario.
2. Intentar login antes de verificar.
3. La sesión debe cerrarse.
4. Debe aparecer el aviso de correo no verificado.
5. Debe existir el formulario de reenvío.

Resultado esperado: no se permite entrar al dashboard.

### Reenvío

1. Obtener el aviso de correo no verificado.
2. Pulsar reenviar.
3. Revisar que se envía una nueva notificación.

Resultado esperado: respuesta genérica aunque el correo no exista.

### Login con Google

1. Abrir `/login`.
2. Pulsar continuar con Google.
3. Autorizar.
4. Volver al callback.

Resultado esperado:

- Usuario nuevo: se crea y queda marcado como verificado.
- Usuario existente por correo: se vincula y queda verificado.
- Usuario existente por `google_id`: se inicia sesión.

### Logout

1. Estar autenticado y verificado.
2. Enviar el formulario de logout.

Resultado esperado: sesión invalidada y redirección al login.

## 16. Límites actuales

- No hay recuperación de contraseña.
- No hay cambio de correo.
- No hay perfil de usuario.
- No hay roles o permisos.
- No hay API o tokens.
- No hay límite de intentos de login.
- No hay bloqueo temporal por intentos fallidos.
- No hay reenvío independiente desde una pantalla pública.
- No hay pruebas automatizadas de autenticación.
- No hay traducciones españolas; la interfaz está en español con texto hardcoded.
- No hay notificaciones de registro en la vista.
- No hay configuración de Google en `.env.example`.
- El dashboard es una pantalla mínima.

## 17. Fallos y riesgos confirmados

### 17.1 Vista de verificación inexistente

`routes/web.php` registra `verification.notice` con `auth.verify-email`, pero el archivo `resources/views/auth/verify-email.blade.php` no existe.

Consecuencia:

- `/email/verify` produce error 500.
- El middleware `verified` puede redirigir a una ruta que no puede renderizar.
- El flujo de usuario no verificado queda roto cuando llega a esa ruta.

Prioridad: alta.

### 17.2 Usuario nuevo de Google queda sin verificar

`User` no permite asignación masiva de `email_verified_at`. `GoogleController` intenta crear el usuario con:

```php
'email_verified_at' => now(),
```

Pero ese atributo es descartado por el modelo.

Consecuencia:

- El usuario creado por Google queda con `email_verified_at = null`.
- Después de `Auth::login()`, el middleware `verified` le impide entrar al dashboard.
- La redirección puede terminar en la vista de verificación inexistente.

Prioridad: alta.

### 17.3 Excepción de estado inválido de Google mal importada

`GoogleController` importa `Nette\InvalidStateException`, pero Socialite lanza `Laravel\Socialite\Two\InvalidStateException`.

Consecuencia:

- El caso específico no se captura por el primer `catch`.
- El error cae al `catch(Throwable)`.
- Se registra como error general y se muestra el mensaje genérico.

Prioridad: media.

### 17.4 Logout sin token CSRF

El formulario de logout en `dashboard.blade.php` no contiene `@csrf`.

Consecuencia:

- El POST a `/logout` puede devolver 419 Page Expired.
- El usuario no podrá cerrar sesión desde el dashboard.

Prioridad: alta.

### 17.5 Contraseña almacenada en sesión al fallar el login

`LoginController` devuelve:

```php
back()->withErrors(...)->withInput();
```

`withInput()` conserva todos los campos enviados, incluida la contraseña.

Consecuencia:

- La contraseña queda en datos flashed de sesión.
- Aunque la vista no vuelve a rellenar el campo, el valor sigue existiendo en sesión.

Prioridad: alta. Debe conservarse solo el correo, por ejemplo con `onlyInput('email')`.

### 17.6 No hay rate limiting de login

El controlador contiene comentarios de pendiente, pero no usa `RateLimiter`, `throttle` ni un límite por usuario/IP.

Consecuencia:

- Se permiten intentos ilimitados de fuerza bruta.
- El sistema no registra intentos fallidos ni aplica espera.

Prioridad: alta.

### 17.7 `lowercase` valida, pero no normaliza

Las reglas `lowercase` en registro, login y reenvío exigen que el correo ya llegue completamente en minúsculas.

Consecuencia:

- Un correo válido con mayúsculas produce error.
- El usuario puede pensar que el correo es inválido.
- No existe normalización explícita antes de validar.

Prioridad: media.

### 17.8 Logout global al rechazar usuario no verificado

El código usa `Auth::logout()` después de `Auth::attempt()`.

`Auth::logout()` rota el `remember_token`. Esto puede invalidar cookies `remember` de otros dispositivos.

La documentación auxiliar propone `logoutCurrentDevice()` para cerrar solo el dispositivo actual.

Consecuencia:

- Un login no verificado desde un dispositivo puede invalidar la sesión persistente de otro dispositivo.
- El comportamiento real no coincide con el diseño descrito en el documento auxiliar.

Prioridad: media.

### 17.9 Registro duplicado no es totalmente concurrente

El controlador hace una búsqueda previa y después crea el usuario.

Consecuencia:

- Dos peticiones concurrentes pueden pasar la búsqueda.
- Una recibe error de clave única no tratado y puede devolver 500.

Prioridad: media.

### 17.10 Rollback de migración Google incorrecto

El método `down()` de la migración intenta eliminar:

```php
$table->dropUnique(['google_ud']);
```

La columna real se llama `google_id`.

Consecuencia:

- `php artisan migrate:rollback` puede fallar al revertir esta migración.

Prioridad: media.

### 17.11 Prueba de características obsoleta

`tests/Feature/ExampleTest.php` espera 200 en `/`, pero `/` devuelve 302 a login.

Consecuencia:

- `php artisan test` falla.
- La prueba no valida autenticación ni verificación.

Prioridad: media.

### 17.12 Configuración de Google incompleta en `.env.example`

`.env.example` no incluye:

- `GOOGLE_CLIENT_ID`.
- `GOOGLE_CLIENT_SECRET`.
- `GOOGLE_REDIRECT_URI`.

Consecuencia:

- Una instalación nueva puede quedar sin credenciales de Google.
- El error aparecerá solo al usar el flujo OAuth.

Prioridad: media.

### 17.13 Claves duplicadas en el `.env` actual

El `.env` actual contiene más de una entrada para varias claves `MAIL_*`.

Consecuencia:

- El valor efectivo depende de cuál se lea al final.
- La configuración puede cambiar entre ejecuciones o entornos.

Prioridad: media.

### 17.14 Logout protegido por `verified`

La ruta `/logout` está dentro del grupo `auth` + `verified`.

Consecuencia:

- Si una sesión autenticada pierde su estado de verificación, el usuario no puede llegar a logout.
- Puede quedar atrapado en una sesión no verificada.

Prioridad: media.

### 17.15 Salida sin escapar en login

La vista imprime `session('verification_email')` mediante `<?= ... ?>`.

Consecuencia:

- La salida no pasa por el escape de Blade.
- Debe utilizarse `{{ session('verification_email') }}`.

Prioridad: baja/media.

## 18. Pruebas manuales recomendadas

### Preparación

1. Configurar `.env`.
2. Ejecutar migraciones.
3. Configurar correo.
4. Ejecutar `npm run build` o `npm run dev`.
5. Crear usuario con factory o seeder.

### Matriz mínima

| Caso | Resultado esperado |
|---|---|
| GET `/` sin sesión | 302 a login |
| GET `/login` | 200 |
| GET `/register` | 200 |
| Registro válido | Usuario creado y correo enviado |
| Registro duplicado | Error en correo |
| Login correcto y verificado | Dashboard |
| Login correcto y no verificado | Login con aviso |
| Login incorrecto | Error de credenciales |
| Enlace válido | `email_verified_at` actualizado |
| Enlace alterado | 403 |
| Enlace expirado | 403 o 419 según middleware |
| Reenvío | Respuesta genérica |
| Google nuevo | Usuario creado y verificado |
| Google existente por correo | Cuenta vinculada |
| Google existente por ID | Login |
| Logout | Sesión cerrada |

### Resultado actual observado

- `php artisan route:list --except-vendor` muestra las 12 rutas web esperadas.
- `php artisan migrate:status` muestra las cuatro migraciones ejecutadas.
- `php artisan test` falla en la prueba de `/`.
- No existen pruebas específicas para registro, login, verificación ni Google.

## 19. Procedimiento de instalación

Desde la raíz del proyecto:

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
npm install
npm run build
php artisan serve
```

En Windows, `cp` puede sustituirse por copiar `.env.example` a `.env`.

Para Google, añadir a `.env`:

```env
GOOGLE_CLIENT_ID=
GOOGLE_CLIENT_SECRET=
GOOGLE_REDIRECT_URI=
```

La URI debe coincidir con la configurada en Google Cloud y con la ruta `/auth/google/callback`.

Para correo de desarrollo, `MAIL_MAILER=log` escribe los mensajes en el log. Para SMTP, configurar host, puerto, usuario y contraseña.

## 20. Orden recomendado para corregir

1. Crear `resources/views/auth/verify-email.blade.php`.
2. Corregir la creación de usuario Google para guardar `email_verified_at` después de crear.
3. Añadir `@csrf` al logout.
4. Cambiar `withInput()` por `onlyInput('email')`.
5. Corregir el namespace de `InvalidStateException`.
6. Implementar límite de intentos de login.
7. Corregir el typo `google_ud`.
8. Sustituir la prueba de ejemplo por pruebas de autenticación.
9. Añadir claves Google a `.env.example`.
10. Resolver claves duplicadas en `.env`.

## 21. Qué debes entender para modificarlo

- `Auth::attempt()` valida credenciales y crea la sesión.
- `Auth::login()` inicia sesión con un usuario ya obtenido.
- `Auth::logout()` limpia la sesión y rota el token `remember`.
- `verified` usa `hasVerifiedEmail()` del modelo.
- `MustVerifyEmail` aporta el comportamiento de verificación.
- `Registered` activa la notificación de correo.
- `Verified` representa la finalización de la verificación.
- `signed` protege enlaces de verificación.
- `throttle` limita solicitudes por IP.
- `Fillable` controla qué atributos pueden asignarse masivamente.
- `password` con cast `hashed` evita almacenar contraseñas en claro.
- `session()->regenerate()` evita fijación de sesión.
- `session()->invalidate()` elimina datos de sesión.
- `regenerateToken()` renueva el token CSRF.

## 22. Conclusión

El proyecto implementa un flujo completo de autenticación local y OAuth, pero todavía contiene fallos concretos que impiden considerar la implementación cerrada.

La base conceptual es correcta: modelo verificado, rutas protegidas, enlaces firmados y separación entre login local y Google. Los puntos críticos son la vista de verificación inexistente, el usuario Google creado como no verificado, el CSRF ausente en logout y la falta de rate limiting en login.

Para usarlo con seguridad, primero corrige esos puntos y añade pruebas específicas. Después puedes ampliar el proyecto con recuperación de contraseña, gestión de perfil y roles.