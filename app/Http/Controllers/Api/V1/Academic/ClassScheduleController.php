<?php

namespace App\Http\Controllers\Api\V1\Academic;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Academic\ClassScheduleRequest;
use App\Models\Classroom;
use App\Services\AcademicScheduleQueryService;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;

class ClassScheduleController extends Controller
{
    public function __invoke(
        ClassScheduleRequest $request,
        Classroom $classroom,
        AcademicScheduleQueryService $service,
    ): JsonResponse {
        return ApiResponse::data(
            $service
                ->forClassroom($classroom, $request->periodId())
                ->map(fn ($entry): array => $service->serializeEntry($entry))
                ->values(),
        );
    }
}
