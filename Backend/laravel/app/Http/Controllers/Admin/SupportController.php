<?php

namespace App\Http\Controllers\Admin;

use App\Application\Support\CloseTicket;
use App\Application\Support\ReplyToTicket;
use App\Application\Support\TicketQueries;
use App\Domain\Shared\NotFound;
use App\Http\Controllers\Controller;
use App\Http\Requests\ListRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SupportController extends Controller
{
    public function __construct(private readonly TicketQueries $tickets) {}

    public function index(ListRequest $request): JsonResponse
    {
        return $this->page($this->tickets->all($request->text('search'), $request->text('status'), $request->pageNumber()));
    }

    public function show(string $number): JsonResponse
    {
        return $this->data($this->tickets->detail($number) ?? throw new NotFound('Conversation not found.'));
    }

    public function reply(Request $request, string $number, ReplyToTicket $reply): JsonResponse
    {
        $input = $request->validate(['message' => ['required', 'string', 'max:4000']]);
        $reply->asStaff($number, $request->user()->id, $input['message']);

        return $this->show($number);
    }

    public function close(string $number, CloseTicket $close): JsonResponse
    {
        $close->handle($number);

        return $this->show($number);
    }
}
