<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('orders:release-unpaid')->everyFiveMinutes()->withoutOverlapping();
