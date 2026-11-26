<?php

use App\Http\Controllers\PublicAnnouncementController;
use App\Http\Controllers\PublicFormController;
use App\Http\Controllers\PublicMediaController;
use App\Http\Controllers\SiteController;
use App\Http\Controllers\SkillGapAssessmentController;
use App\Http\Controllers\SkillGapAssessmentLookupController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\VendorEmployeePdfController;

Route::get('/', [SiteController::class, 'home'])->name('site.home');
Route::get('/page/{slug}', [SiteController::class, 'page'])->name('site.page');
Route::get('/advertisements', fn () => redirect()->route('site.notices', 'advertisement'))->name('site.advertisements');
Route::get('/tenders', fn () => redirect()->route('site.notices', 'tender'))->name('site.tenders');
Route::get('/news', fn () => redirect()->route('site.notices', 'news'))->name('site.news');
Route::get('/notices/{type}', [SiteController::class, 'notices'])->name('site.notices');
Route::get('/notice/{slug}', [SiteController::class, 'notice'])->name('site.notice');
Route::get('/downloads', [SiteController::class, 'downloads'])->name('site.downloads');
Route::get('/team', [SiteController::class, 'team'])->name('site.team');
Route::get('/contact', [SiteController::class, 'contact'])->name('site.contact');
Route::post('/contact', [SiteController::class, 'contactSubmit'])
    ->middleware('throttle:10,1')
    ->name('site.contact.submit');
Route::get('/courses', [SiteController::class, 'courses'])->name('site.courses');
Route::get('/gallery', [SiteController::class, 'gallery'])->name('site.gallery');
Route::get('/gallery/{slug}', [SiteController::class, 'galleryShow'])->name('site.gallery.show');
Route::get('/search', [SiteController::class, 'search'])->name('site.search');

Route::get('/media/{path}', [PublicMediaController::class, 'show'])
    ->where('path', '.*')
    ->name('media.public');

// Google Forms Clone Routes
Route::get('/f/{slug}', [PublicFormController::class, 'show'])->name('forms.show');
Route::get('/f/{slug}/login', [PublicFormController::class, 'login'])->name('forms.login');
Route::post('/f/{slug}', [PublicFormController::class, 'submit'])
    ->middleware('throttle:15,1')
    ->name('forms.submit');

// Public Announcements (Class Schedule Display)
Route::get('/current-announcement', [PublicAnnouncementController::class, 'index'])->name('public.announcements');

// Short URL Redirects
Route::get('/c1', fn() => redirect()->route('public.announcements'));

// Skill Gap Assessment Custom Form (auth protected)
Route::middleware(['web', 'auth'])->group(function () {
    Route::get('/skill-gap/create', \App\Livewire\SkillGapAssessmentForm::class)->name('skill-gap.create');
    Route::get('/skill-gap-assessments/{skillGapAssessment}/pdf', [SkillGapAssessmentController::class, 'pdf'])
        ->name('skill-gap-assessments.pdf');
    // Bulk PDF step-wise export routes
    Route::prefix('skill-gap-assessments/bulk-pdf')->name('skill-gap.bulk-pdf.')->group(function () {
        Route::post('/preview-count', [\App\Http\Controllers\SkillGapBulkPdfExportController::class, 'previewCount'])->name('preview-count');
        Route::post('/init', [\App\Http\Controllers\SkillGapBulkPdfExportController::class, 'init'])->name('init');
        Route::post('/step', [\App\Http\Controllers\SkillGapBulkPdfExportController::class, 'step'])->name('step');
        Route::post('/finalize', [\App\Http\Controllers\SkillGapBulkPdfExportController::class, 'finalize'])->name('finalize');
        Route::get('/download', [\App\Http\Controllers\SkillGapBulkPdfExportController::class, 'download'])->name('download');
        Route::post('/cancel', [\App\Http\Controllers\SkillGapBulkPdfExportController::class, 'cancel'])->name('cancel');
    });

    Route::prefix('skill-gap-assessments/lookup')->name('skill-gap.lookup.')->group(function () {
        Route::get('/vendors', [SkillGapAssessmentLookupController::class, 'vendors'])->name('vendors');
        Route::get('/employees', [SkillGapAssessmentLookupController::class, 'employees'])->name('employees');
        Route::get('/job-roles', [SkillGapAssessmentLookupController::class, 'jobRoles'])->name('job-roles');
        Route::get('/company-bp-names', [SkillGapAssessmentLookupController::class, 'companyBpNames'])->name('company-bp-names');
    });
});

Route::middleware(['auth'])->get(
    '/vendor-employee-pdf-exports/{export}/download',
    [VendorEmployeePdfController::class, 'download']
)->name('vendor-employee-pdf-exports.download');

Route::middleware(['auth'])->get(
    '/vendor-employee-pdf-exports/{export}/status',
    [VendorEmployeePdfController::class, 'status']
)->name('vendor-employee-pdf-exports.status');

Route::middleware(['auth'])->get(
    '/vendor-employee-pdf-exports/{export}/progress',
    [VendorEmployeePdfController::class, 'progress']
)->name('vendor-employee-pdf-exports.progress');