<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

// Planification des rappels SMS pour les rendez-vous
Schedule::command('rdv:send-reminders')
    ->dailyAt('12:00')
    ->description('Envoyer les rappels SMS pour les rendez-vous (date de rappel)')
    ->timezone('Africa/Brazzaville');

Schedule::command('rdv:send-day-reminders')
    ->dailyAt('07:00')
    ->description('Envoyer les rappels SMS pour les rendez-vous du jour')
    ->timezone('Africa/Brazzaville');
