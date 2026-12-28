<?php

namespace App\Http\Controllers;

use App\Domain\Marketing\SubscriberRepository;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class NewsletterController extends Controller
{
    /** The answer never reveals whether the email was already on the list. */
    public function __invoke(Request $request, SubscriberRepository $subscribers): Response
    {
        $input = $request->validate(['email' => ['required', 'email', 'max:190']]);
        $subscribers->add($input['email']);

        return response()->noContent(201);
    }
}
