<?php

use Illuminate\Support\Facades\Schedule;

// Check stock every night at 02:00 (container time, usually UTC).
Schedule::command('shop:stock-warning')->dailyAt('02:00');
