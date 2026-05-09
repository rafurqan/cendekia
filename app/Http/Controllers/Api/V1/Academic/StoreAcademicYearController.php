<?php

namespace App\Http\Controllers\Api\V1\Academic;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Academic\StoreAcademicYearRequest;
use App\Models\AcademicYear;
use App\Services\AcademicPlanningService;
use App\Services\RecordAccessService;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class StoreAcademicYearController extends Controller
{
    public function __invoke(StoreAcademicYearRequest $request, AcademicPlanningService $planning, RecordAccessService $access): JsonResponse
    {
        $validated = $request->validated();
        $institution = $request->institution();
        abort_unless($access->canManageInstitution($request->user(), $institution->id), 403);

        $year = DB::transaction(function () use ($validated, $institution, $planning): AcademicYear {
            $year = AcademicYear::query()->updateOrCreate(
                [
                    'name' => $validated['name'],
                ],
                [
                    'institution_id' => null,
                    'start_date' => $validated['start_date'],
                    'end_date' => $validated['end_date'],
                    'is_active' => (bool) ($validated['is_active'] ?? false),
                ],
            );

            $planning->ensureAcademicPeriods($institution, $year);

            return $year->fresh(['institution', 'academicTerms', 'academicPeriods.curriculum']);
        });

        return ApiResponse::data($year, 201);
    }
}
