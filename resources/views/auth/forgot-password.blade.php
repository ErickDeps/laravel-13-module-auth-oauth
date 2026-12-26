<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Registro de usuarios</title>
</head>
<body>
    <h1>
        Recuperar contraseña
    </h1>


    @if (session('status'))
        <div>
            {{ session('status') }}
        </div>
    @endif



    <form method="POST" action="{{ route('password.email') }}">

        @csrf


        <label>
            Correo electrónico
        </label>


        <input type="email" name="email" value="{{ old('email') }}" required>


        @error('email')
            <span>
                {{ $message }}
            </span>
        @enderror


        <button type="submit">
            Enviar enlace
        </button>


    </form>
</body>
</html>
