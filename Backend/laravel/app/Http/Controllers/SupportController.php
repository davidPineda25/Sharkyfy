<?php

namespace App\Http\Controllers;

use App\Application\Support\OpenTicket;
use App\Application\Support\ReplyToTicket;
use App\Application\Support\TicketQueries;
use App\Domain\Shared\NotFound;
use App\Http\Requests\ListRequest;
use App\Http\Requests\Support\OpenTicketRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SupportController extends Controller
{
    public function __construct(private readonly TicketQueries $tickets) {}

    /** Guests can write too, so the session is optional. */
    public function store(OpenTicketRequest $request, OpenTicket $open): JsonResponse
    {
        $user = auth('sanctum')->user();
        // With a session the conversation belongs to the account, whatever email was typed.
        $data = $request->validated();
        if ($user !== null) {
            $data['email'] = $user->email;
        }

        return $this->data(['number' => $open->handle($user?->id, $data)->number], 201);
    }

    public function index(ListRequest $request): JsonResponse
    {
        return $this->page($this->tickets->ofCustomer($request->user()->id, $request->pageNumber()));
    }

    public function show(Request $request, string $number): JsonResponse
    {
        return $this->data(
            $this->tickets->detail($number, $request->user()->id) ?? throw new NotFound('Conversation not found.'),
        );
    }

    public function reply(Request $request, string $number, ReplyToTicket $reply): JsonResponse
    {
        $input = $request->validate(['message' => ['required', 'string', 'max:4000']]);
        $reply->asCustomer($number, $request->user()->id, $input['message']);

        return $this->show($request, $number);
    }
}
