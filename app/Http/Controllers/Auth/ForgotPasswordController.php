<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\PasswordChangeRequest;
use App\Models\User;
use Illuminate\Foundation\Auth\SendsPasswordResetEmails;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ForgotPasswordController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Password Reset Controller
    |--------------------------------------------------------------------------
    |
    | This controller is responsible for handling password reset emails and
    | includes a trait which assists in sending these notifications from
    | your application to your users. Feel free to explore this trait.
    |
    */

    use SendsPasswordResetEmails;

    private const REQUEST_PENDING_MESSAGE = 'Si existe una cuenta con ese correo, la solicitud quedará pendiente de autorización antes de actualizar la contraseña.';

    public function __construct()
    {
        $this->middleware('throttle:5,1')->only('sendResetLinkEmail');
    }

    public function sendResetLinkEmail(Request $request): RedirectResponse|JsonResponse
    {
        $this->validateEmail($request);
        $validated = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = User::query()->where('email', $request->input('email'))->first();

        if ($user !== null) {
            $passwordChangeRequest = PasswordChangeRequest::query()->firstOrNew([
                'user_id' => $user->getKey(),
                'status' => PasswordChangeRequest::STATUS_PENDING,
            ]);
            $passwordChangeRequest->new_password_hash = Hash::make($validated['password']);
            $passwordChangeRequest->save();
        }

        if ($request->wantsJson()) {
            return response()->json(['message' => self::REQUEST_PENDING_MESSAGE]);
        }

        return back()->with('status', self::REQUEST_PENDING_MESSAGE);
    }
}
