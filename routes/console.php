<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

// Traitement des communications planifiées — 1 job dispatché par tenant actif toutes les minutes
Schedule::command('communication:process-scheduled')->everyMinute()->withoutOverlapping();
