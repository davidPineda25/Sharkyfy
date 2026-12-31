<?php

namespace App\Http\Controllers;

use App\Application\User\LogIn;
use App\Application\User\RecoverAccount;
use App\Application\User\RegisterUser;
use App\Application\User\SendRecoveryCode;
use App\Http\Requests\User\RegisterRequest;
use App\Http\SessionCookie;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function register(RegisterRequest $request, RegisterUser $register): Response
    {
        $token = $register->handle($request->input('name'), $request->input('email'), $request->input('password'));

        return response()->noContent(201)->withCookie(SessionCookie::with($token));
    }

    public function login(Request $request, LogIn $logIn): Response
    {
        $input = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);

        return response()->noContent()->withCookie(SessionCookie::with($logIn->handle($input['email'], $input['password'])));
    }

    /** The answer is the same with and without an account. */
    public function sendCode(Request $request, SendRecoveryCode $send): Response
    {
        $send->handle($request->validate(['email' => ['required', 'email', 'ascii']])['email']);

        return response()->noContent();
    }

    public function recover(Request $request, RecoverAccount $recover): Response
    {
        $input = $request->validate([
            'email' => ['required', 'email', 'ascii'],
            'code' => ['required', 'digits:6'],
            'password' => ['required', 'string', 'max:72', Password::min(8)->letters()->numbers()],
        ]);

        $token = $recover->handle($input['email'], $input['code'], $input['password']);

        return response()->noContent()->withCookie(SessionCookie::with($token));
    }

    public function logout(Request $request): Response
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent()->withCookie(SessionCookie::forget());
    }
}
