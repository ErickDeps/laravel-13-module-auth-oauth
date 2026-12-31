<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Registro de usuarios</title>
</head>
<body>
    <h3>Registro de usuarios</h3>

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

    <form action="{{ route('register.store') }}" method="post">
        @csrf

        {{-- Nombre --}}
        <div>
            <label for="name">Nombre</label>
            <input type="text" name="name" id="name" value="{{ old('name') }}" required>
            @error('name')
                <span>{{ $message }}</span>
            @enderror
        </div>

        {{-- Correo --}}
        <div>
            <label for="email">Correo</label>
            <input type="email" name="email" id="email" value="{{ old('email') }}" required >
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

        {{-- Confirmar contraseña --}}
        <div>
            <label for="password_confirmation">Confirmar contraseña</label>
            <input type="password" name="password_confirmation" id="password_confirmation">
        </div>

        <button type="submit">Registrarse</button>
        <a href="{{ route('login') }}">Ya tienes una cuenta? Inicia sesión</a>

    </form>
</body>
</html>
