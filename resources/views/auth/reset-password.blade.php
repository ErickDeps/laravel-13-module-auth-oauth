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
        Nueva contraseña
    </h1>


    <form method="POST" action="{{ route('password.update') }}">

        @csrf


        <input type="hidden" name="token" value="{{ $token }}">


        <input type="hidden" name="email" value="{{ $email }}">




        <label>
            Nueva contraseña
        </label>


        <input type="password" name="password" required>
        @error('password')
            <div>
                {{ $message }}
            </div>
        @enderror


        <label>
            Confirmar contraseña
        </label>


        <input type="password" name="password_confirmation" required>
        @error('password_confirmation')
            <div>
                {{ $message }}
            </div>
        @enderror

        <button type="submit">
            Cambiar contraseña
        </button>


    </form>
</body>

</html>
