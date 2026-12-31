<?php

namespace App\Http\Controllers;

use App\Application\User\ChangePassword;
use App\Application\User\UpdateProfile;
use App\Application\User\UserQueries;
use App\Http\Requests\User\ProfileRequest;
use App\Http\SessionCookie;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rules\Password;

class AccountController extends Controller
{
    public function __construct(private readonly UserQueries $users) {}

    public function show(Request $request): JsonResponse
    {
        return $this->data($this->users->profile($request->user()->id));
    }

    public function update(ProfileRequest $request, UpdateProfile $update): JsonResponse
    {
        $update->handle($request->user()->id, $request->validated());

        return $this->data($this->users->profile($request->user()->id));
    }

    public function password(Request $request, ChangePassword $change): Response
    {
        $input = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'max:72', Password::min(8)->letters()->numbers()],
        ]);

        $token = $change->handle($request->user()->id, $input['current_password'], $input['password']);

        return response()->noContent()->withCookie(SessionCookie::with($token));
    }
}
