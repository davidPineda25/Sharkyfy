<?php

namespace App\Http\Controllers\Admin;

use App\Application\Dashboard\DashboardQueries;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function __invoke(DashboardQueries $dashboard): JsonResponse
    {
        return $this->data($dashboard->summary(14));
    }
}
