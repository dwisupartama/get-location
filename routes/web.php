<?php

use App\Http\Controllers\VisitorController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::post('/track', [VisitorController::class, 'store'])->name('track')->middleware('throttle:120,1');
