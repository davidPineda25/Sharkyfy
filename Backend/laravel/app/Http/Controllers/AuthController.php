<?php

namespace App\Http\Controllers;

use App\Application\User\LogIn;
use App\Application\User\RegisterUser;
use App\Http\Requests\User\RegisterRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class AuthController extends Controller
{
    public function register(RegisterRequest $request, RegisterUser $register): JsonResponse
    {
        $token = $register->handle($request->input('name'), $request->input('email'), $request->input('password'));

        return $this->data(['token' => $token], 201);
    }

    public function login(Request $request, LogIn $logIn): JsonResponse
    {
        $input = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);

        return $this->data(['token' => $logIn->handle($input['email'], $input['password'])]);
    }

    public function logout(Request $request): Response
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }
}
