<?php

use App\Http\Controllers\Administration\InvoiceImportTemplateController;
use App\Http\Controllers\AuditLogs\AuditLogExportController;
use App\Http\Controllers\BulkData\ClassroomExcelController;
use App\Http\Controllers\BulkData\StudentExcelController;
use App\Http\Controllers\BulkData\TeacherExcelController;
use App\Http\Controllers\Ppdb\PublicRegistrationController;
use App\Http\Controllers\Ppdb\RegistrationFileController;
use App\Http\Controllers\Ppdb\ShowPublicWebsiteController;
use App\Http\Controllers\ShowFoundationWebsiteController;
use App\Http\Controllers\ShowInstitutionProfileController;
use App\Models\Classroom;
use App\Models\StaffProfile;
use App\Models\Student;
use App\Models\Teacher;
use App\Services\RecordAccessService;
use App\Support\MasterData\MasterDataRegistry;
use Illuminate\Support\Facades\Route;

Route::get('/', ShowFoundationWebsiteController::class)
    ->name('foundation.public.show');
Route::get('instansi/{institution:code}', ShowInstitutionProfileController::class)
    ->name('foundation.public.institution');
Route::get('ppdb-site/{institution:code}', ShowPublicWebsiteController::class)
    ->name('ppdb.public.show');
Route::get('ppdb-site/{institution:code}/pendaftaran', [PublicRegistrationController::class, 'show'])
    ->name('ppdb.public.register');
Route::post('ppdb-site/{institution:code}/pendaftaran', [PublicRegistrationController::class, 'store'])
    ->middleware('throttle:ppdb-registration')
    ->name('ppdb.public.register.store');
Route::get('ppdb-site/{institution:code}/status', [PublicRegistrationController::class, 'status'])
    ->middleware('throttle:ppdb-registration')
    ->name('ppdb.public.status');
Route::get('ppdb-site/{institution:code}/invoice/{registration:invoice_number}', [PublicRegistrationController::class, 'invoice'])
    ->name('ppdb.public.invoice');
Route::post('ppdb-site/{institution:code}/invoice/{registration:invoice_number}/metode-pembayaran', [PublicRegistrationController::class, 'updatePaymentMethod'])
    ->middleware('throttle:ppdb-registration')
    ->name('ppdb.public.invoice.payment-method');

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

            Route::get('data-pendaftar/{registration}/files/{field}', RegistrationFileController::class)
                ->where('field', '[^/]+')
                ->name('applicants.files.show');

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

    Route::view('academic', 'academic.index')
        ->middleware('can:academic.view')
        ->name('academic.index');

    Route::view('academic/classes', 'academic.classes')
        ->middleware('can:academic.view')
        ->name('academic.classes.index');

    Route::get('academic/classes/excel/template', [ClassroomExcelController::class, 'template'])
        ->middleware('can:academic.manage')
        ->name('academic.classes.excel.template');

    Route::get('academic/classes/excel/export', [ClassroomExcelController::class, 'export'])
        ->middleware('can:academic.view')
        ->name('academic.classes.excel.export');

    Route::post('academic/classes/excel/import', [ClassroomExcelController::class, 'import'])
        ->middleware('can:academic.manage')
        ->name('academic.classes.excel.import');

    Route::get('academic/classes/{classroom}', function (Classroom $classroom, RecordAccessService $access) {
        abort_unless($access->canViewClassroom(request()->user(), $classroom), 403);

        return view('academic.class-detail', ['classroom' => $classroom]);
    })
        ->middleware('can:academic.view')
        ->name('academic.classes.show');

    Route::get('academic/classes/{classroom}/students', function (Classroom $classroom, RecordAccessService $access) {
        abort_unless($access->canViewClassroom(request()->user(), $classroom), 403);

        return view('academic.class-students', ['classroom' => $classroom]);
    })
        ->middleware('can:academic.view')
        ->name('academic.classes.students');

    Route::view('academic/subjects', 'academic.subjects')
        ->middleware('can:academic.view')
        ->name('academic.subjects.index');

    Route::view('academic/years', 'academic.years')
        ->middleware('can:academic.view')
        ->name('academic.years.index');

    Route::view('academic/teaching-assignments', 'academic.teaching-assignments')
        ->middleware('can:academic.view')
        ->name('academic.teaching-assignments.index');

    Route::view('academic/schedules', 'academic.schedules')
        ->middleware('can:academic.view')
        ->name('academic.schedules.index');

    Route::view('academic/class-promotions', 'academic.class-promotions')
        ->middleware('can:academic.manage')
        ->name('academic.class-promotions.index');

    Route::view('academic/activity-attendances', 'academic.activity-attendances')
        ->middleware('can:academic.view')
        ->name('academic.activity-attendances.index');

    Route::view('academic/assignments', 'academic.assignments')
        ->middleware('can:academic.view')
        ->name('academic.assignments.index');

    Route::view('academic/calendar', 'academic.calendar')
        ->middleware('can:academic.view')
        ->name('academic.calendar.index');

    Route::view('academic/report-cards', 'academic.report-cards')
        ->middleware('can:academic.view')
        ->name('academic.report-cards.index');

    Route::get('academic/attendances', fn () => redirect()->route('academic.attendances.students'))
        ->middleware('can:academic.view')
        ->name('academic.attendances.index');

    Route::view('academic/attendances/students', 'academic.attendances-students')
        ->middleware('can:academic.view')
        ->name('academic.attendances.students');

    Route::view('academic/attendances/staff', 'academic.attendances-staff')
        ->middleware('can:academic.view')
        ->name('academic.attendances.staff');

    Route::view('academic/attendances/subjects', 'academic.attendances-subjects')
        ->middleware('can:academic.view')
        ->name('academic.attendances.subjects');

    Route::view('academic/attendances/input', 'academic.attendance-entry')
        ->middleware('can:academic.manage')
        ->name('academic.attendances.entry');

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

    Route::get('students/excel/template', [StudentExcelController::class, 'template'])
        ->middleware('can:students.create')
        ->name('students.excel.template');

    Route::get('students/excel/export', [StudentExcelController::class, 'export'])
        ->middleware('can:students.view')
        ->name('students.excel.export');

    Route::post('students/excel/import', [StudentExcelController::class, 'import'])
        ->middleware('can:students.create')
        ->name('students.excel.import');

    Route::view('portal/siswa/jadwal', 'students.schedule')
        ->name('students.schedule.portal');

    Route::view('portal/guru/jadwal', 'teachers.schedule')
        ->name('teachers.schedule.portal');

    Route::get('students/{student}/schedule', function (Student $student, RecordAccessService $access) {
        abort_unless($access->canViewStudent(request()->user(), $student), 403);

        return view('students.schedule', ['student' => $student]);
    })
        ->middleware('can:students.view')
        ->name('students.schedule.show');

    Route::get('students/{student}/edit', function (Student $student, RecordAccessService $access) {
        abort_unless($access->canManageStudent(request()->user(), $student), 403);

        return view('students.edit', ['student' => $student]);
    })
        ->middleware('can:students.update')
        ->name('students.edit');

    Route::get('teachers/{teacher}/schedule', function (Teacher $teacher, RecordAccessService $access) {
        abort_unless($access->canViewTeacher(request()->user(), $teacher), 403);

        return view('teachers.schedule', ['teacher' => $teacher]);
    })
        ->middleware('can:teachers.view')
        ->name('teachers.schedule.show');

    Route::view('teachers', 'teachers.index')
        ->middleware('can:teachers.view')
        ->name('teachers.index');

    Route::view('teachers/create', 'teachers.create')
        ->middleware('can:teachers.create')
        ->name('teachers.create');

    Route::get('teachers/excel/template', [TeacherExcelController::class, 'template'])
        ->middleware('can:teachers.create')
        ->name('teachers.excel.template');

    Route::get('teachers/excel/export', [TeacherExcelController::class, 'export'])
        ->middleware('can:teachers.view')
        ->name('teachers.excel.export');

    Route::post('teachers/excel/import', [TeacherExcelController::class, 'import'])
        ->middleware('can:teachers.create')
        ->name('teachers.excel.import');

    Route::get('teachers/{teacher}/edit', function (Teacher $teacher, RecordAccessService $access) {
        abort_unless($access->canManageTeacher(request()->user(), $teacher), 403);

        return view('teachers.edit', ['teacher' => $teacher]);
    })
        ->middleware('can:teachers.update')
        ->name('teachers.edit');

    Route::view('staff/create', 'staff.create')
        ->middleware('can:staff.create')
        ->name('staff.create');

    Route::get('staff/{staff}/edit', function (StaffProfile $staff, RecordAccessService $access) {
        abort_unless($access->canManageStaffProfile(request()->user(), $staff), 403);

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

    Route::view('settings/master-data', 'settings.master-data')
        ->middleware('can:settings.view')
        ->name('settings.master-data');

    Route::get('settings/master-data/{section}/create', function (string $section) {
        try {
            $sectionConfig = MasterDataRegistry::section($section);
        } catch (InvalidArgumentException) {
            abort(404);
        }

        return view('settings.master-data-create', [
            'sectionKey' => $section,
            'sectionConfig' => $sectionConfig,
        ]);
    })
        ->middleware('can:settings.update')
        ->name('settings.master-data.create');

    Route::get('settings/master-data/{section}/{recordId}/edit', function (string $section, string $recordId) {
        try {
            $sectionConfig = MasterDataRegistry::section($section);
        } catch (InvalidArgumentException) {
            abort(404);
        }

        return view('settings.master-data-edit', [
            'sectionKey' => $section,
            'sectionConfig' => $sectionConfig,
            'recordId' => $recordId,
        ]);
    })
        ->middleware('can:settings.update')
        ->name('settings.master-data.edit');

    Route::view('settings/foundation-profile', 'settings.foundation-profile')
        ->middleware('can:settings.view')
        ->name('settings.foundation-profile');

    Route::view('settings/institution-profile', 'settings.institution-profile')
        ->middleware('can:settings.view')
        ->name('settings.institution-profile');

    Route::view('audit-logs', 'audit-logs.index')
        ->middleware('can:audit-logs.view')
        ->name('audit-logs.index');

    Route::get('audit-logs/export', AuditLogExportController::class)
        ->middleware('can:audit-logs.view')
        ->name('audit-logs.export');
});

Route::view('profile', 'profile')
    ->middleware(['auth', 'active.user'])
    ->name('profile');

require __DIR__.'/auth.php';
