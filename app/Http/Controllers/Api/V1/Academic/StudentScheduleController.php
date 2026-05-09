<?php

namespace App\Http\Controllers\Api\V1\Academic;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Academic\StudentScheduleRequest;
use App\Models\Student;
use App\Services\AcademicScheduleQueryService;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;

class StudentScheduleController extends Controller
{
    public function __invoke(
        StudentScheduleRequest $request,
        Student $student,
        AcademicScheduleQueryService $service,
    ): JsonResponse {
        return ApiResponse::data(
            $service
                ->forStudent($student, $request->periodId())
                ->map(fn ($entry): array => $service->serializeEntry($entry))
                ->values(),
        );
    }
}
