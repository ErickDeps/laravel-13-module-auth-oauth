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

    <form action="{{ route('login.authenticate') }}" method="post">
        @csrf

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

        <button type="submit">Registrarse</button>

    </form>

</body>
</html>
