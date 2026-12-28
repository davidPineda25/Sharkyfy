<?php

namespace App\Http\Controllers;

use App\Application\Address\DeleteAddress;
use App\Application\Address\SaveAddress;
use App\Domain\Address\AddressRepository;
use App\Http\Requests\User\AddressRequest;
use App\Http\Resources\AddressResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class AddressController extends Controller
{
    public function index(Request $request, AddressRepository $addresses): JsonResponse
    {
        return $this->data(AddressResource::collection($addresses->allOf($request->user()->id)));
    }

    public function store(AddressRequest $request, SaveAddress $save): JsonResponse
    {
        return $this->data(new AddressResource($save->handle($request->user()->id, null, $request->validated())), 201);
    }

    public function update(AddressRequest $request, int $id, SaveAddress $save): JsonResponse
    {
        return $this->data(new AddressResource($save->handle($request->user()->id, $id, $request->validated())));
    }

    public function destroy(Request $request, int $id, DeleteAddress $delete): Response
    {
        $delete->handle($request->user()->id, $id);

        return response()->noContent();
    }
}
