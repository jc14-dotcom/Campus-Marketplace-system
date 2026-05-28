<?php

use Database\Seeders\PreviewPurgeSeeder;
use Database\Seeders\PreviewSystemSeeder;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('preview:seed', function () {
    $this->info('Seeding preview dataset with local media copies...');

    $this->call('db:seed', [
        '--class' => PreviewSystemSeeder::class,
        '--force' => true,
    ]);

    $this->info('Preview dataset is ready.');
})->purpose('Populate screenshot-ready preview data and images.');

Artisan::command('preview:purge', function () {
    $this->info('Removing preview dataset and preview media files...');

    $this->call('db:seed', [
        '--class' => PreviewPurgeSeeder::class,
        '--force' => true,
    ]);

    $this->info('Preview dataset has been removed.');
})->purpose('Remove preview-only sample data and media files.');
