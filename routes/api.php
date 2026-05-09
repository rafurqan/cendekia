<?php

use App\Http\Controllers\Api\V1\Academic\ClassPromotionCommitController;
use App\Http\Controllers\Api\V1\Academic\ClassPromotionPreviewController;
use App\Http\Controllers\Api\V1\Academic\ClassScheduleController;
use App\Http\Controllers\Api\V1\Academic\HomeroomController;
use App\Http\Controllers\Api\V1\Academic\StoreAcademicYearController;
use App\Http\Controllers\Api\V1\Academic\StudentScheduleController;
use App\Http\Controllers\Api\V1\Academic\TeacherScheduleController;
use App\Http\Controllers\Api\V1\Academic\TeachingAssignmentTeacherController;
use App\Http\Controllers\Api\V1\Auth\CardLoginController;
use App\Http\Controllers\Api\V1\Auth\LoginController;
use App\Http\Controllers\Api\V1\Auth\LogoutController;
use App\Http\Controllers\Api\V1\Auth\MeController;
use App\Http\Controllers\Api\V1\Auth\RefreshTokenController;
use Illuminate\Support\Facades\Route;

Route::middleware('reset.auth-guards')->prefix('v1')->group(function () {
    Route::prefix('auth')->group(function () {
        Route::post('login', LoginController::class)
            ->middleware('throttle:api-login');

        Route::post('card-login', CardLoginController::class)
            ->middleware('throttle:api-login');

        Route::post('refresh', RefreshTokenController::class)
            ->middleware('throttle:api-refresh');

        Route::middleware(['auth:sanctum', 'active.api-user'])->group(function () {
            Route::get('me', MeController::class);
            Route::post('logout', LogoutController::class);
        });
    });

    Route::middleware(['auth:sanctum', 'active.api-user'])->group(function () {
        Route::get('students/{student}/schedule', StudentScheduleController::class);
        Route::get('teachers/{teacher}/schedule', TeacherScheduleController::class);
        Route::get('classes/{classroom}/schedule', ClassScheduleController::class)
            ->middleware('can:academic.view');

        Route::post('academic-years', StoreAcademicYearController::class)
            ->middleware('can:academic.manage');
        Route::post('classes/{classroom}/homerooms', HomeroomController::class)
            ->middleware('can:academic.manage');
        Route::patch('classes/{classroom}/homerooms', HomeroomController::class)
            ->middleware('can:academic.manage');
        Route::post('teaching-assignments/{teachingAssignment}/teachers', TeachingAssignmentTeacherController::class)
            ->middleware('can:academic.manage');
        Route::post('class-promotions/preview', ClassPromotionPreviewController::class)
            ->middleware('can:academic.manage');
        Route::post('class-promotions/commit', ClassPromotionCommitController::class)
            ->middleware('can:academic.manage');
    });
});
