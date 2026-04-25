<?php

namespace App\Http\Controllers\Ppdb;

use App\Http\Controllers\Controller;
use App\Models\StaffInstitution;
use App\Services\PpdbRegistrationService;
use App\Services\PpdbWebSettingsService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PublicRegistrationController extends Controller
{
    public function show(
        StaffInstitution $institution,
        PpdbWebSettingsService $settingsService,
        PpdbRegistrationService $registrationService,
    ): View {
        $setting = $settingsService->forInstitution($institution);
        $form = $registrationService->buildPublicForm($setting);

        return view('ppdb.public-register', [
            'institution' => $institution,
            'setting' => $setting,
            'formSections' => $form['sections'],
            'isRegistrationOpen' => $registrationService->registrationIsOpen($setting),
            'paymentPreview' => $registrationService->paymentSnapshotForSubmission($setting, []),
        ]);
    }

    public function store(
        Request $request,
        StaffInstitution $institution,
        PpdbWebSettingsService $settingsService,
        PpdbRegistrationService $registrationService,
    ): RedirectResponse {
        $setting = $settingsService->forInstitution($institution);

        $registration = $registrationService->register(
            $setting,
            (array) $request->input('values', []),
            (array) $request->file('uploads', []),
        );

        return redirect()
            ->route('ppdb.public.register', $institution->code)
            ->with('ppdb_registration_success', [
                'registration_number' => $registration->registration_number,
                'applicant_name' => $registration->applicant_name,
            ]);
    }
}
