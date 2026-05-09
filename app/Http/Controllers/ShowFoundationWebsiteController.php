<?php

namespace App\Http\Controllers;

use App\Models\PpdbWebSetting;
use App\Models\StaffInstitution;
use App\Services\FoundationProfileService;
use App\Services\InstitutionProfileService;
use App\Services\PpdbWebSettingsService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Schema;

class ShowFoundationWebsiteController extends Controller
{
    public function __invoke(
        FoundationProfileService $foundationProfileService,
        InstitutionProfileService $institutionProfileService,
        PpdbWebSettingsService $ppdbWebSettingsService,
    ): View {
        $profile = $foundationProfileService->currentOrDefault();

        $institutionProfiles = collect();

        if (Schema::hasTable('staff_institutions')) {
            $hasPpdbSettingsTable = Schema::hasTable('ppdb_web_settings');

            $institutionProfiles = StaffInstitution::query()
                ->active()
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get()
                ->map(function (StaffInstitution $institution) use (
                    $institutionProfileService,
                    $ppdbWebSettingsService,
                    $hasPpdbSettingsTable,
                ): array {
                    $setting = $hasPpdbSettingsTable
                        ? $ppdbWebSettingsService->forInstitutionOrDefault($institution)
                        : new PpdbWebSetting([
                            'institution_id' => $institution->id,
                            'site_title' => $institution->name,
                            'ppdb_status' => 'inactive',
                        ]);

                    return [
                        'institution' => $institution,
                        'institutionProfile' => $institutionProfileService->forInstitutionOrDefault($institution),
                        'setting' => $setting,
                    ];
                })
                ->values();
        }

        return view('foundation.public-show', [
            'profile' => $profile,
            'institutionProfiles' => $institutionProfiles,
        ]);
    }
}
