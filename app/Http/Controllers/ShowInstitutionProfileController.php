<?php

namespace App\Http\Controllers;

use App\Models\StaffInstitution;
use App\Services\FoundationProfileService;
use App\Services\InstitutionProfileService;
use App\Services\PpdbWebSettingsService;
use Illuminate\Contracts\View\View;

class ShowInstitutionProfileController extends Controller
{
    public function __invoke(
        StaffInstitution $institution,
        FoundationProfileService $foundationProfileService,
        InstitutionProfileService $institutionProfileService,
        PpdbWebSettingsService $ppdbWebSettingsService,
    ): View {
        abort_unless($institution->is_active, 404);

        return view('foundation.public-institution', [
            'foundationProfile' => $foundationProfileService->currentOrDefault(),
            'institution' => $institution,
            'institutionProfile' => $institutionProfileService->forInstitutionOrDefault($institution),
            'setting' => $ppdbWebSettingsService->forInstitutionOrDefault($institution),
        ]);
    }
}
