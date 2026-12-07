<?php

use Illuminate\Support\Facades\Artisan;

Artisan::command('simutu:about', function () {
    $this->info('SIMUTU Institut API — Laravel 12');
})->purpose('Display SIMUTU application information');
