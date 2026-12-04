<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Automazione AI: ogni giorno alle 7 (ora italiana) il promemoria dei task
// in scadenza il giorno dopo. Lo esegue lo scheduler di Laravel:
// in sviluppo con "php artisan schedule:work".
Schedule::command('tasks:promemoria')
    ->dailyAt('16:44')
    ->timezone('Europe/Rome');
