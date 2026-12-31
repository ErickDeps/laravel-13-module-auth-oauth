# Laravel 13 - Authentication & Google OAuth

## Descripción del proyecto

Este proyecto implementa una estructura de autenticación web utilizando **Laravel 13**, cuyo propósito es centralizar y organizar los principales procesos relacionados con la gestión de identidad y acceso de usuarios.

La aplicación integra dos mecanismos de autenticación:

- Autenticación tradicional mediante correo electrónico y contraseña.
- Autenticación delegada mediante Google OAuth 2.0.

Además, incorpora un proceso de verificación de correo electrónico como parte del ciclo de registro, así como mecanismos para controlar el acceso a las secciones privadas de la aplicación.

El proyecto está organizado por responsabilidades, separando las rutas, controladores, modelos, vistas y configuraciones para facilitar su lectura, mantenimiento y extensión.

---

# 1. Instalación del proyecto

## 1.1 Requisitos previos

Antes de comenzar, es necesario contar con las siguientes herramientas:

- PHP 8.3 o superior
- Composer
- Node.js y npm
- MySQL, MariaDB o SQLite
- Git
- Extensiones PHP requeridas por Laravel 13

---

## 1.2 Clonar el repositorio

Clonar el proyecto desde GitHub:

```bash
git clone https://github.com/ErickDeps/laravel-13-module-auth-oauth.git
```

Ingresar al directorio:

```bash
cd laravel-13-module-auth-oauth
```

---

## 1.3 Instalar dependencias de PHP

Ejecutar Composer para instalar las dependencias del proyecto:

```bash
composer install
```

---

## 1.4 Configurar las variables de entorno

Crear el archivo `.env` utilizando como referencia el archivo `.env.example`:

```bash
cp .env.example .env
```

En Windows se puede realizar la copia manualmente.

Generar la clave de aplicación:

```bash
php artisan key:generate
```

---

## 1.5 Configurar la base de datos

Editar el archivo `.env` y establecer los parámetros de conexión.

Ejemplo utilizando MySQL:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=laravel_auth
DB_USERNAME=root
DB_PASSWORD=
```

Es necesario crear previamente la base de datos correspondiente.

También es posible utilizar SQLite configurando:

```env
DB_CONNECTION=sqlite
```

En este caso, debe existir el archivo de base de datos en la ubicación configurada por Laravel.

---

## 1.6 Ejecutar las migraciones

Una vez configurada la conexión, ejecutar las migraciones:

```bash
php artisan migrate
```

Esto creará las tablas necesarias para el funcionamiento de la aplicación.

---

## 1.7 Instalar dependencias frontend

Instalar las dependencias de JavaScript:

```bash
npm install
```

Compilar los recursos frontend:

```bash
npm run build
```

Durante el desarrollo se puede utilizar:

```bash
npm run dev
```

---

## 1.8 Configurar Google OAuth

Para habilitar la autenticación mediante Google, es necesario registrar una aplicación en Google Cloud Console.

1. Acceder a https://console.cloud.google.com/
2. Crear un proyecto o seleccionar uno existente.
3. Configurar la pantalla de consentimiento OAuth.
4. Crear credenciales OAuth 2.0 de tipo aplicación web.
5. Configurar las URI de redirección autorizadas.

Para el entorno local registrar:

```text
http://127.0.0.1:8000/auth/google/callback
```

Agregar las credenciales al archivo `.env`:

```env
GOOGLE_CLIENT_ID=tu_google_client_id
GOOGLE_CLIENT_SECRET=tu_google_client_secret
GOOGLE_REDIRECT_URI=http://127.0.0.1:8000/auth/google/callback
```

Los nombres de las variables deben coincidir con los utilizados en `config/services.php`.

> **Importante**
>
> Las credenciales OAuth son información sensible y nunca deben publicarse en el repositorio.

---

## 1.9 Configurar el correo electrónico

La aplicación utiliza el sistema de notificaciones de Laravel para gestionar la verificación del correo electrónico.

Para desarrollo se puede utilizar el controlador de logs:

```env
MAIL_MAILER=log
```

Los mensajes se almacenarán en:

```text
storage/logs/laravel.log
```

Para utilizar un servidor SMTP:

```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.example.com
MAIL_PORT=587
MAIL_USERNAME=tu_usuario
MAIL_PASSWORD=tu_contraseña
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS="noreply@example.com"
MAIL_FROM_NAME="${APP_NAME}"
```

---

## 1.10 Iniciar la aplicación

Iniciar el servidor:

```bash
php artisan serve
```

La aplicación estará disponible en:

```text
http://127.0.0.1:8000
```

Para trabajar con Vite durante el desarrollo mantener también en ejecución:

```bash
npm run dev
```

---

# 2. ¿Cómo leer el proyecto?

Para comprender el funcionamiento de la aplicación se recomienda seguir el recorrido de una petición desde su entrada hasta la respuesta que recibe el usuario.

Laravel utiliza una arquitectura basada en el patrón MVC (Modelo-Vista-Controlador), complementada con middleware para controlar el acceso y servicios del framework para resolver tareas específicas.

El recorrido general es el siguiente:

```text
                Usuario
                   |
                   v
             routes/web.php
                   |
                   v
              Middleware
                   |
                   v
              Controller
                   |
          +--------+--------+
          |                 |
          v                 v
        Modelos          Servicios
          |                 |
          +--------+--------+
                   |
                   v
                 Vista
                   |
                   v
              Respuesta HTTP
```

## Orden recomendado de lectura

1. `routes/web.php`
2. `app/Http/Controllers/`
3. `app/Models/User.php`
4. `database/migrations/`
5. `resources/views/`
6. `config/`
7. `bootstrap/app.php`

---

# 3. Organización de los módulos funcionales

Aunque el proyecto utiliza la estructura convencional de Laravel y no un sistema de módulos independientes, su funcionalidad puede entenderse mediante los siguientes módulos lógicos.

---

## 3.1 Módulo de registro de usuarios

**Controlador**

```
app/Http/Controllers/Auth/RegisterController.php
```

**Vista**

```
resources/views/auth/register.blade.php
```

Responsabilidades:

- Recibir los datos del formulario.
- Validar nombre, correo y contraseña.
- Verificar que el correo no exista.
- Crear el usuario.
- Disparar el evento `Registered`.
- Iniciar el proceso de verificación del correo.

> El registro no concede acceso al sistema hasta completar la verificación del correo.

---

## 3.2 Módulo de autenticación tradicional

**Controlador**

```
app/Http/Controllers/Auth/LoginController.php
```

**Vista**

```
resources/views/auth/login.blade.php
```

Responsabilidades:

- Validar credenciales.
- Utilizar el sistema de autenticación de Laravel.
- Verificar el estado del correo.
- Administrar la sesión.
- Implementar "Recordarme".
- Cerrar sesión.

La autenticación utiliza el guard **web** basado en sesiones.

> Autenticarse correctamente no implica tener autorización para acceder al Dashboard. El usuario también debe haber verificado su correo electrónico.

---

## 3.3 Módulo de autenticación mediante Google OAuth 2.0

**Controlador**

```
app/Http/Controllers/Auth/GoogleController.php
```

**Configuración**

```
config/services.php
```

Este módulo utiliza **Laravel Socialite**.

Proceso:

### Redirección

- Redirecciona al usuario hacia Google.

### Callback

Cuando Google devuelve la información:

- Recupera los datos del usuario.
- Comprueba que el correo esté verificado.
- Busca por `google_id`.
- Si no existe, busca por correo.
- Vincula la cuenta existente.
- Crea un nuevo usuario cuando es necesario.
- Inicia sesión.
- Regenera el identificador de sesión.

La relación entre cuentas locales y Google se almacena mediante el campo `google_id`.

---

## 3.4 Módulo de verificación de correo electrónico

**Controlador**

```
app/Http/Controllers/Auth/VerificationController.php
```

**Modelo**

```
app/Models/User.php
```

Responsabilidades:

- Procesar el enlace de verificación.
- Validar identidad.
- Validar hash.
- Validar firma.
- Validar expiración.
- Actualizar `email_verified_at`.
- Disparar el evento `Verified`.
- Permitir reenviar la notificación.

El módulo utiliza el contrato `MustVerifyEmail`.

---

## 3.5 Módulo de control de acceso y Dashboard

**Controlador**

```
app/Http/Controllers/Admin/DashboardController.php
```

**Vista**

```
resources/views/admin/dashboard.blade.php
```

Middleware utilizados:

- `auth`
- `verified`

Actualmente el Dashboard únicamente representa una pantalla protegida.

---

## 3.6 Módulo de gestión de sesiones

Este módulo utiliza los mecanismos nativos de Laravel.

Responsabilidades:

- Iniciar sesión.
- Regenerar Session ID.
- Recordar sesión.
- Cerrar sesión.
- Invalidar sesión.
- Regenerar el token CSRF.

Configuración principal:

- `config/session.php`
- `config/auth.php`

---

# 4. Modelo principal y persistencia

## Modelo User

Archivo:

```
app/Models/User.php
```

El modelo extiende de `Authenticatable`, implementa `MustVerifyEmail` y utiliza los traits:

- HasFactory
- Notifiable

### Principales atributos

| Atributo | Responsabilidad |
|----------|-----------------|
| id | Identificador del usuario |
| name | Nombre del usuario |
| email | Correo electrónico |
| email_verified_at | Estado de verificación |
| password | Contraseña cifrada |
| google_id | Identificador de Google |
| remember_token | Persistencia de autenticación |

---

## Migraciones

Directorio:

```
database/migrations/
```

Tablas principales:

- users
- password_reset_tokens
- sessions
- cache
- cache_locks
- jobs
- job_batches
- failed_jobs

La migración adicional agrega el campo `google_id`.

---

# 5. Vistas y presentación

Directorio:

```text
resources/views/
├── auth/
│   ├── login.blade.php
│   └── register.blade.php
│
├── admin/
│   └── dashboard.blade.php
│
└── welcome.blade.php
```

Las vistas utilizan Blade como motor de plantillas.

---

# 6. Configuración e integración con Laravel

| Archivo | Responsabilidad |
|----------|-----------------|
| config/auth.php | Guards y autenticación |
| config/services.php | Google OAuth |
| config/mail.php | Envío de correos |
| config/session.php | Sesiones |
| config/cache.php | Caché |
| config/queue.php | Colas |
| bootstrap/app.php | Inicialización |
| routes/web.php | Rutas |

---

# 7. Flujo de interacción entre módulos

## Escenario A - Registro y verificación

```text
Usuario
   |
   v
RegisterController
   |
   v
Validación de datos
   |
   v
Modelo User
   |
   v
Creación de usuario
   |
   v
Evento Registered
   |
   v
Notificación de verificación
   |
   v
VerificationController
   |
   v
Actualización de email_verified_at
   |
   v
Usuario habilitado para acceder
```

---

## Escenario B - Autenticación tradicional

```text
Usuario
   |
   v
LoginController
   |
   v
Validación de credenciales
   |
   v
Auth::attempt()
   |
   v
Comprobación de verificación
   |
   +---- No verificado
   |         |
   |         v
   |     Acceso restringido
   |
   +---- Verificado
             |
             v
       Regeneración de sesión
             |
             v
          Dashboard
```

---

## Escenario C - Google OAuth

```text
Usuario
   |
   v
GoogleController
   |
   v
Redirección a Google
   |
   v
Autenticación externa
   |
   v
Callback OAuth
   |
   v
Validación del correo
   |
   v
Búsqueda de usuario
   |
   +---- google_id existente
   |
   +---- Correo existente
   |          |
   |          v
   |     Vincular cuenta
   |
   +---- Usuario nuevo
              |
              v
         Crear usuario
              |
              v
       Iniciar sesión
              |
              v
          Dashboard
```

---

# 8. Consideraciones sobre el alcance

Actualmente el proyecto incluye:

- Registro tradicional.
- Inicio de sesión tradicional.
- Google OAuth.
- Vinculación de cuentas.
- Verificación de correo.
- Reenvío de correos de verificación.
- Gestión de sesiones.
- Protección mediante middleware.
- Dashboard básico.

No incluye:

- Roles y permisos.
- Administración avanzada de usuarios.
- Recuperación de contraseñas.
- Autenticación mediante API.
- Gestión de perfiles.
- Otros proveedores OAuth.

---

# 9. Criterio de extensión del proyecto

Al agregar nuevas funcionalidades se recomienda mantener la separación de responsabilidades.

- La autenticación debe permanecer dentro del módulo **Auth**.
- El Dashboard debe mantener sus propios controladores.
- Las reglas del usuario deben residir en el modelo o componentes específicos.
- Las rutas únicamente deben definir puntos de entrada.
- Las vistas deben limitarse a la presentación.

El objetivo es conservar una arquitectura sencilla, mantenible y escalable.

---

# 10. Documentación complementaria

Para conocer con mayor profundidad el funcionamiento interno del proyecto consultar:

- `DOCUMENTACION.md`
- `authentication_verification_email.md`

---

# Autor

**Desarrollado por ErickDeps**

Repositorio:

**laravel-13-module-auth-oauth**
