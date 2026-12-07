<?php

use Illuminate\Support\Facades\Route;

Route::get('/', fn () => response()->json([
    'application' => 'SIMUTU Institut API',
    'version' => '0.1.0',
    'status' => 'running',
]));
