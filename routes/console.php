<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('app:seed-if-empty', function () {
    if (\App\Models\Shipment::count() === 0) {
        $this->call('db:seed', ['--force' => true]);
    } else {
        $this->info('Database already seeded; skipping.');
    }
})->purpose('Seed demo data only when the shipments table is empty');
