<?php

use App\Http\Controllers\Ppdb\PublicRegistrationController;
use App\Http\Controllers\Ppdb\ShowPublicWebsiteController;
use App\Models\StaffProfile;
use App\Models\Student;
use App\Models\Teacher;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome');
Route::get('ppdb-site/{institution:code}', ShowPublicWebsiteController::class)
    ->name('ppdb.public.show');
Route::get('ppdb-site/{institution:code}/pendaftaran', [PublicRegistrationController::class, 'show'])
    ->name('ppdb.public.register');
Route::post('ppdb-site/{institution:code}/pendaftaran', [PublicRegistrationController::class, 'store'])
    ->name('ppdb.public.register.store');

Route::middleware(['auth', 'active.user'])->group(function () {
    Route::view('dashboard', 'dashboard')
        ->name('dashboard');

    Route::prefix('ppdb')
        ->name('ppdb.')
        ->middleware('can:ppdb.view')
        ->group(function () {
            Route::get('/', fn () => redirect()->route('ppdb.web-settings'))
                ->name('index');

            Route::view('pengaturan-web', 'ppdb.web-settings')
                ->name('web-settings');

            Route::view('data-pendaftar', 'ppdb.applicants.index')
                ->name('applicants.index');

            Route::view('pembayaran', 'ppdb.payments.index')
                ->name('payments.index');
        });

    Route::view('users', 'users.index')
        ->middleware('can:users.view')
        ->name('users.index');

    Route::view('staff', 'staff.index')
        ->middleware('can:staff.view')
        ->name('staff.index');

    Route::view('students', 'students.index')
        ->middleware('can:students.view')
        ->name('students.index');

    Route::view('students/create', 'students.create')
        ->middleware('can:students.create')
        ->name('students.create');

    Route::get('students/{student}/edit', function (Student $student) {
        return view('students.edit', ['student' => $student]);
    })
        ->middleware('can:students.update')
        ->name('students.edit');

    Route::view('teachers', 'teachers.index')
        ->middleware('can:teachers.view')
        ->name('teachers.index');

    Route::view('teachers/create', 'teachers.create')
        ->middleware('can:teachers.create')
        ->name('teachers.create');

    Route::get('teachers/{teacher}/edit', function (Teacher $teacher) {
        return view('teachers.edit', ['teacher' => $teacher]);
    })
        ->middleware('can:teachers.update')
        ->name('teachers.edit');

    Route::view('staff/create', 'staff.create')
        ->middleware('can:staff.create')
        ->name('staff.create');

    Route::get('staff/{staff}/edit', function (StaffProfile $staff) {
        return view('staff.edit', ['staff' => $staff]);
    })
        ->middleware('can:staff.update')
        ->name('staff.edit');

    Route::view('roles', 'roles.index')
        ->middleware('can:roles.view')
        ->name('roles.index');

    Route::view('permissions', 'permissions.index')
        ->middleware('can:permissions.view')
        ->name('permissions.index');

    Route::view('audit-logs', 'audit-logs.index')
        ->middleware('can:audit-logs.view')
        ->name('audit-logs.index');
});

Route::view('profile', 'profile')
    ->middleware(['auth', 'active.user'])
    ->name('profile');

require __DIR__.'/auth.php';
