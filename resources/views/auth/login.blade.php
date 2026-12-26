<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Inicio de sesión</title>
</head>

<body>
    <h3>Inicio de sesión</h3>
    @if (session('error'))
        <div>
            {{ session('error') }}
        </div>
    @endif

    @if (session('status'))
        <div class="alert alert-success">
            {{ session('status') }}
        </div>
    @endif


    <form action="{{ route('login.authenticate') }}" method="post">
        @csrf

        {{-- Correo --}}
        <div>
            <label for="email">Correo</label>
            <input type="email" name="email" id="email" value="{{ old('email') }}" required>
            @error('email')
                <span>{{ $message }}</span>
            @enderror
        </div>

        {{-- Contraseña --}}
        <div>
            <label for="password">Contraseña</label>
            <input type="password" name="password" id="password" required>
            @error('password')
                <span>{{ $message }}</span>
            @enderror
        </div>
        <div>
            <label for="remember"><input type="checkbox" name="remember" id="remember"> Recordarme</label>
        </div>

        <button type="submit">Entrar</button>

        <br>

        <a href="{{ route('google.redirect') }}">
            <button type="button">
                <img src="https://www.svgrepo.com/show/475656/google-color.svg" width="20" alt="Google">

                Continuar con Google
            </button>
        </a>
        <br><br>
        <a href="{{ route('password.request') }}">¿Olvidaste tu contraseña?</a>
        <br><br>
        <a href="{{ route('register') }}">No tienes una cuenta? Regístrate</a>

    </form>
    @if (session('unverified'))
    <?= session('verification_email')?>
        <div class="alert alert-warning">

            Tu correo electrónico todavía no está verificado.

            Debes verificarlo antes de acceder al sistema.

            <form method="POST" action="{{ route('verification.send') }}">

                @csrf

                <input type="hidden" name="email" value="{{ session('verification_email') }}">

                <button type="submit">
                    Reenviar correo de verificación
                </button>

            </form>

        </div>
    @endif

</body>

</html>
