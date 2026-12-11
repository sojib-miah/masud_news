<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Storage;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::call(function () {
    $disk = Storage::disk('public');
    foreach ($disk->allFiles('temp/editor') as $file) {
        if (
            $disk->lastModified($file)
            < now()->subHours(24)->timestamp
        ) {
            $disk->delete($file);
        }
    }
})->hourly();
