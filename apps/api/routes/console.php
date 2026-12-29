<?php

use Illuminate\Support\Facades\Artisan;

Artisan::command('church:about', function () {
    $this->info('Church Management Platform API');
})->purpose('Show the church API identity');
