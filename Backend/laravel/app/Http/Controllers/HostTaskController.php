<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

/** For hosts without a terminal: they run these commands with a request that carries CRON_SECRET. */
class HostTaskController extends Controller
{
    public function prepare(Request $request): JsonResponse
    {
        return $this->run($request, 'store:prepare');
    }

    public function releaseUnpaid(Request $request): JsonResponse
    {
        return $this->run($request, 'orders:release-unpaid');
    }

    private function run(Request $request, string $command): JsonResponse
    {
        $secret = config('store.cron_secret');
        abort_unless($secret && hash_equals($secret, (string) $request->bearerToken()), 401);

        set_time_limit(0);
        $code = Artisan::call($command);

        return response()->json(['output' => trim(Artisan::output())], $code === 0 ? 200 : 500);
    }
}
