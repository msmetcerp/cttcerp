<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\Desk\DeskAttendanceController;
use App\Http\Controllers\Api\V1\EnrollmentController;
use App\Http\Controllers\Api\V1\Mobile\AttendanceController;
use App\Http\Controllers\Api\V1\Mobile\AuthController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    // Group 1: Student Mobile App API (/api/v1/mobile/*)
    Route::prefix('mobile')->group(function (): void {
        Route::post('/auth/login', [AuthController::class, 'login'])
            ->middleware('throttle:10,1')
            ->name('api.v1.mobile.auth.login');

        Route::post('/auth/refresh', [AuthController::class, 'refresh'])
            ->middleware('throttle:20,1')
            ->name('api.v1.mobile.auth.refresh');

        Route::middleware('mobile.auth')->group(function (): void {
            Route::post('/devices/attest-ios', [AuthController::class, 'attestIos'])
                ->middleware('throttle:10,60')
                ->name('api.v1.mobile.devices.attest-ios');

            Route::post('/consent', [AuthController::class, 'consent'])
                ->middleware('throttle:20,60')
                ->name('api.v1.mobile.consent');

            Route::post('/attendance/challenge', [AttendanceController::class, 'challenge'])
                ->middleware('throttle:20,1')
                ->name('api.v1.mobile.attendance.challenge');

            Route::post('/attendance/submit', [AttendanceController::class, 'submit'])
                ->middleware('throttle:10,1')
                ->name('api.v1.mobile.attendance.submit');

            Route::get('/attendance/status', [AttendanceController::class, 'status'])
                ->middleware('throttle:60,1')
                ->name('api.v1.mobile.attendance.status');

            Route::post('/gate-passes', [AttendanceController::class, 'storeGatePass'])
                ->middleware('throttle:10,60')
                ->name('api.v1.mobile.gate-passes.store');

            Route::get('/notifications', [AttendanceController::class, 'notifications'])
                ->middleware('throttle:60,1')
                ->name('api.v1.mobile.notifications.index');
        });
    });

    // Group 2: Warden Desk Terminal API (/api/v1/desk/*)
    Route::prefix('desk')->middleware('desk.signature')->group(function (): void {
        Route::get('/roster-sync', [DeskAttendanceController::class, 'rosterSync'])
            ->middleware('throttle:30,60')
            ->name('api.v1.desk.roster-sync');

        Route::post('/challenge', [DeskAttendanceController::class, 'challenge'])
            ->middleware('throttle:120,1')
            ->name('api.v1.desk.challenge');

        Route::post('/attendance/identify-and-mark', [DeskAttendanceController::class, 'identifyAndMark'])
            ->middleware('throttle:120,1')
            ->name('api.v1.desk.attendance.identify-and-mark');

        Route::post('/warden/override', [DeskAttendanceController::class, 'wardenOverride'])
            ->middleware('throttle:30,1')
            ->name('api.v1.desk.warden.override');

        Route::post('/sync-offline', [DeskAttendanceController::class, 'syncOffline'])
            ->middleware('throttle:30,1')
            ->name('api.v1.desk.sync-offline');

        Route::post('/heartbeat', [DeskAttendanceController::class, 'heartbeat'])
            ->middleware('throttle:10,1')
            ->name('api.v1.desk.heartbeat');
    });

    // Group 3: Biometric Enrollment & DPDP Opt-Out / Erasure (/api/v1/enrollment/*)
    Route::prefix('enrollment')->group(function (): void {
        Route::post('/enroll', [EnrollmentController::class, 'enroll'])
            ->middleware('throttle:20,1')
            ->name('api.v1.enrollment.enroll');

        Route::post('/withdraw', [EnrollmentController::class, 'withdrawAndErase'])
            ->middleware('throttle:10,60')
            ->name('api.v1.enrollment.withdraw');
    });
});
