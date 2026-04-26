<?php

use App\Http\Controllers\Administration\InvoiceImportTemplateController;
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
    ->middleware('throttle:ppdb-registration')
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

    Route::prefix('administration')
        ->name('administration.')
        ->group(function () {
            Route::view('invoices', 'administration.invoices-list')
                ->middleware('can:administration.invoices.view')
                ->name('invoices.index');

            Route::view('invoices/create', 'administration.invoices-create')
                ->middleware('can:administration.invoices.manage')
                ->name('invoices.create');

            Route::get('invoices/template', InvoiceImportTemplateController::class)
                ->middleware('can:administration.invoices.manage')
                ->name('invoices.template');

            Route::view('invoices/payments', 'administration.invoices-payments')
                ->middleware('can:administration.invoices.view')
                ->name('invoices.payments');

            Route::view('invoices/recap', 'administration.invoices-recap')
                ->middleware('can:administration.invoices.view')
                ->name('invoices.recap');

            Route::view('invoices/debts', 'administration.invoices-debts')
                ->middleware('can:administration.invoices.view')
                ->name('invoices.debts');

            Route::view('inventory', 'administration.inventory')
                ->middleware('can:administration.inventory.view')
                ->name('inventory.index');

            Route::view('announcements', 'administration.announcements')
                ->middleware('can:administration.announcements.view')
                ->name('announcements.index');

            Route::view('donations', 'administration.donations')
                ->middleware('can:administration.donations.view')
                ->name('donations.index');

            Route::view('whatsapp', 'administration.whatsapp')
                ->middleware('can:administration.whatsapp.view')
                ->name('whatsapp.index');

            Route::view('guest-books', 'administration.guest-books')
                ->middleware('can:administration.guest-books.view')
                ->name('guest-books.index');
        });

    Route::view('finance', 'finance.index')
        ->middleware('can:finance.view')
        ->name('finance.index');

    Route::view('finance/transactions', 'finance.transactions')
        ->middleware('can:finance.view')
        ->name('finance.transactions.index');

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
