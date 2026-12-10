<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\Request;

class VerificationController extends Controller
{
    public function verify(Request $request, String $id, String $hash)
    {
        $user = User::findOrFail($id);

        if(! hash_equals(sha1($user->getEmailForVerification()), $hash)) {
            abort(403);
        }

        if(!$user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();

            event(new Verified($user));
        }

        return redirect()->route('login')->with('status', 'Tu correo ha sido verificado, Ya puedes iniciar sesión.');

    }

    public function resend(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'lowercase'],
        ]);

        $user = User::where('email', $validated['email'])->first();

        if ($user && !$user->hasVerifiedEmail()) {
            $user->sendEmailVerificationNotification();
        }

        return redirect()->route('login')->with('status', 'Si la cuenta existe y necesita verificación, recibirás un correo.');
    }
}
