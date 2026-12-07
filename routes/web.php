<?php

use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Pantalla informativa
Route::view('/email/verify', 'auth.verify-email')->name('verification.notice');

// Procesar el enlace de verificación
Route::get('/email/verify/{id}/{hash}', function (Request $request, string $id, string $hash) {
    $user = User::findOrFail($id);

    // Comprobar que el hash corresponde al correo del usuario
    if (!hash_equals(sha1($user->getEmailForVerification()), $hash)) {
        abort(403);
    }

    if (!$user->hasVerifiedEmail()) {
        $user->markEmailAsVerified();

        event(new Verified($user));
    }

    return redirect()->route('login')->with('status', 'Tu correo ha sido verificado. Ya puedes iniciar sesión.');
})
    ->middleware(['signed', 'throttle:6,1'])
    ->name('verification.verify');
