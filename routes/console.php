<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

use App\Models\Project;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::call(function () {
    $date = now()->toDateString();

    Project::pluck('id')->each(function ($projectId) use ($date) {
        Artisan::call('alerts:schedule-digests', [
            'projectId' => $projectId,
            '--date' => $date,
            '--type' => 'daily',
        ]);
    });
})->dailyAt('00:00');