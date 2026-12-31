<?php

namespace App\Http\Controllers;

use App\Application\User\LogIn;
use App\Application\User\RegisterUser;
use App\Http\Requests\User\RegisterRequest;
use App\Http\SessionCookie;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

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

    public function logout(Request $request): Response
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent()->withCookie(SessionCookie::forget());
    }
}
