<?php

use App\Http\Controllers\PublicAnnouncementController;
use App\Http\Controllers\PublicFormController;
use App\Http\Controllers\PublicMediaController;
use App\Http\Controllers\SkillGapAssessmentController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/media/{path}', [PublicMediaController::class, 'show'])
    ->where('path', '.*')
    ->name('media.public');

// Google Forms Clone Routes
Route::get('/f/{slug}', [PublicFormController::class, 'show'])->name('forms.show');
Route::get('/f/{slug}/login', [PublicFormController::class, 'login'])->name('forms.login');
Route::post('/f/{slug}', [PublicFormController::class, 'submit'])->name('forms.submit');

// Public Announcements (Class Schedule Display)
Route::get('/current-announcement', [PublicAnnouncementController::class, 'index'])->name('public.announcements');

// Short URL Redirects
Route::get('/c1', fn() => redirect()->route('public.announcements'));

// Skill Gap Assessment Custom Form (auth protected)
Route::middleware(['web', 'auth'])->group(function () {
    Route::get('/skill-gap/create', \App\Livewire\SkillGapAssessmentForm::class)->name('skill-gap.create');
    Route::get('/skill-gap-assessments/{skillGapAssessment}/pdf', [SkillGapAssessmentController::class, 'pdf'])
        ->name('skill-gap-assessments.pdf');
});
