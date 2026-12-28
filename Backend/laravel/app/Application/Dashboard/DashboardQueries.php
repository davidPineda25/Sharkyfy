<?php

namespace App\Application\Dashboard;

interface DashboardQueries
{
    /** @return array<string, mixed> */
    public function summary(int $days): array;
}
