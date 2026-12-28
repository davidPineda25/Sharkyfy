<?php

namespace App\Http\Controllers\Admin;

use App\Application\User\ManageUserAccess;
use App\Application\User\UserQueries;
use App\Domain\User\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\ListRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(ListRequest $request, UserQueries $users): JsonResponse
    {
        return $this->page($users->all($request->text('search'), $request->text('role'), $request->pageNumber()));
    }

    public function access(Request $request, int $id, ManageUserAccess $manage): Response
    {
        $input = $request->validate([
            'role' => ['required', Rule::enum(Role::class)],
            'is_active' => ['required', 'boolean'],
        ]);
        $manage->handle($request->user()->id, $id, Role::from($input['role']), $request->boolean('is_active'));

        return response()->noContent();
    }
}
