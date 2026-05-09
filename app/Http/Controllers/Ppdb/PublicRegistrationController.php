<?php

namespace App\Http\Controllers\Ppdb;

use App\Http\Controllers\Controller;
use App\Models\PpdbRegistration;
use App\Models\StaffInstitution;
use App\Services\PpdbRegistrationService;
use App\Services\PpdbWebSettingsService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class PublicRegistrationController extends Controller
{
    public function show(
        StaffInstitution $institution,
        PpdbWebSettingsService $settingsService,
        PpdbRegistrationService $registrationService,
    ): View {
        abort_unless($institution->is_active, 404);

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
        abort_unless($institution->is_active, 404);

        if (filled($request->input('company_website'))) {
            throw ValidationException::withMessages([
                'registration' => 'Pendaftaran tidak dapat diproses.',
            ]);
        }

        $setting = $settingsService->forInstitution($institution);

        $registration = $registrationService->register(
            $setting,
            (array) $request->input('values', []),
            (array) $request->file('uploads', []),
        );

        return redirect()
            ->route('ppdb.public.invoice', [
                'institution' => $institution->code,
                'registration' => $registration->invoice_number,
                'key' => $registration->invoice_access_token,
            ])
            ->with('ppdb_registration_success', [
                'registration_number' => $registration->registration_number,
                'invoice_number' => $registration->invoice_number,
                'invoice_url' => route('ppdb.public.invoice', [
                    'institution' => $institution->code,
                    'registration' => $registration->invoice_number,
                    'key' => $registration->invoice_access_token,
                ]),
                'applicant_name' => $registration->applicant_name,
                'payment_status' => $registration->payment_status,
                'payment_amount' => $registration->payment_amount,
                'minimum_payment_amount' => $registration->minimum_payment_amount,
                'preferred_payment_method' => $registration->preferred_payment_method,
                'payment_components' => data_get($registration->payment_snapshot, 'components', []),
            ]);
    }

    public function invoice(
        Request $request,
        StaffInstitution $institution,
        PpdbRegistration $registration,
        PpdbRegistrationService $registrationService,
    ): View {
        $this->authorizeInvoiceAccess($request, $institution, $registration);

        return view('ppdb.public-invoice', [
            'institution' => $institution,
            'registration' => $registration->loadMissing(['institution', 'setting', 'academicYear', 'payments']),
            'paymentMethodOptions' => $registrationService->publicPaymentMethodOptions(),
            'registrationService' => $registrationService,
            'accessKey' => (string) $request->query('key', $request->input('key')),
        ]);
    }

    public function status(
        Request $request,
        StaffInstitution $institution,
        PpdbWebSettingsService $settingsService,
        PpdbRegistrationService $registrationService,
    ): View {
        abort_unless($institution->is_active, 404);

        $setting = $settingsService->forInstitution($institution);
        $registrationNumber = trim((string) $request->query('registration_number', ''));
        $accessKey = trim((string) $request->query('access_key', ''));
        $registration = null;

        if ($registrationNumber !== '') {
            $request->validate([
                'registration_number' => ['string', 'max:50'],
                'access_key' => ['required', 'string', 'max:100'],
            ], attributes: [
                'registration_number' => 'nomor pendaftaran',
                'access_key' => 'kode akses',
            ]);

            $candidate = PpdbRegistration::query()
                ->where('institution_id', $institution->id)
                ->where('registration_number', $registrationNumber)
                ->first();

            if ($candidate instanceof PpdbRegistration && hash_equals((string) $candidate->invoice_access_token, $accessKey)) {
                $registration = $candidate->load(['institution', 'setting', 'academicYear', 'payments']);
            }
        }

        return view('ppdb.public-status', [
            'institution' => $institution,
            'setting' => $setting,
            'registrationNumber' => $registrationNumber,
            'accessKey' => $accessKey,
            'registration' => $registration,
            'timeline' => $registration ? $registrationService->publicTrackingTimeline($registration) : [],
            'reRegistrationSummary' => $registration ? $registrationService->reRegistrationSummary($registration) : null,
            'registrationService' => $registrationService,
        ]);
    }

    public function updatePaymentMethod(
        Request $request,
        StaffInstitution $institution,
        PpdbRegistration $registration,
        PpdbRegistrationService $registrationService,
    ): RedirectResponse {
        $this->authorizeInvoiceAccess($request, $institution, $registration);

        $validated = $request->validate([
            'preferred_payment_method' => ['required', 'string'],
        ], attributes: [
            'preferred_payment_method' => 'metode pembayaran',
        ]);

        $registrationService->updatePreferredPaymentMethod(
            $registration,
            (string) $validated['preferred_payment_method'],
        );

        return redirect()
            ->route('ppdb.public.invoice', [
                'institution' => $institution->code,
                'registration' => $registration->invoice_number,
                'key' => (string) $request->query('key', $request->input('key')),
            ])
            ->with('ppdb_invoice_status', 'Metode pembayaran berhasil diperbarui.');
    }

    protected function authorizeInvoiceAccess(Request $request, StaffInstitution $institution, PpdbRegistration $registration): void
    {
        abort_unless($institution->is_active, 404);
        abort_unless($registration->institution_id === $institution->id, 404);

        $accessKey = (string) $request->query('key', $request->input('key'));
        $storedKey = (string) $registration->invoice_access_token;

        abort_unless($accessKey !== '' && $storedKey !== '' && hash_equals($storedKey, $accessKey), 404);
    }
}
