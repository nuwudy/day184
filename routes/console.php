<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('day184:sync-drive')->dailyAt('23:30');
