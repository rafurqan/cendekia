<?php

namespace App\Http\Controllers\Api\V1\Academic;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Academic\TeacherScheduleRequest;
use App\Models\Teacher;
use App\Services\AcademicScheduleQueryService;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;

class TeacherScheduleController extends Controller
{
    public function __invoke(
        TeacherScheduleRequest $request,
        Teacher $teacher,
        AcademicScheduleQueryService $service,
    ): JsonResponse {
        return ApiResponse::data(
            $service
                ->forTeacher($teacher, $request->periodId(), $request->leadOnly())
                ->map(fn ($entry): array => $service->serializeEntry($entry))
                ->values(),
        );
    }
}
