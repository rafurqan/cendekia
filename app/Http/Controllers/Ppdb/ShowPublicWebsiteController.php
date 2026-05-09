<?php

namespace App\Http\Controllers\Ppdb;

use App\Http\Controllers\Controller;
use App\Models\StaffInstitution;
use App\Models\Student;
use App\Services\PpdbAnalyticsService;
use App\Services\PpdbWebSettingsService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ShowPublicWebsiteController extends Controller
{
    public function __invoke(
        Request $request,
        StaffInstitution $institution,
        PpdbWebSettingsService $settingsService,
        PpdbAnalyticsService $analyticsService,
    ): View {
        abort_unless($institution->is_active, 404);

        $setting = $settingsService->forInstitutionOrDefault($institution);

        if ($setting->exists) {
            $analyticsService->recordLandingVisit($setting, $request);
        }

        $acceptedStudents = Student::query()
            ->where('institution_id', $institution->id)
            ->when(
                $setting->academic_year_id,
                fn ($query) => $query->where('academic_year_id', $setting->academic_year_id),
            )
            ->with(['academicYear'])
            ->orderBy('full_name')
            ->limit(10)
            ->get();

        return view('ppdb.public-show', [
            'institution' => $institution,
            'setting' => $setting,
            'acceptedStudents' => $acceptedStudents,
        ]);
    }
}
