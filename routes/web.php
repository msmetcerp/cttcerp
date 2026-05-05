<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PublicFormController;

Route::get('/', function () {
    return view('welcome');
});

// Google Forms Clone Routes
Route::get('/f/{slug}', [PublicFormController::class, 'show'])->name('forms.show');
Route::post('/f/{slug}', [PublicFormController::class, 'submit'])->name('forms.submit');
