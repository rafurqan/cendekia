<?php

namespace App\Http\Controllers\Api\V1\Academic;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Academic\HomeroomRequest;
use App\Models\Classroom;
use App\Services\AcademicPlanningService;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;

class HomeroomController extends Controller
{
    public function __invoke(
        HomeroomRequest $request,
        Classroom $classroom,
        AcademicPlanningService $planning,
    ): JsonResponse {
        $validated = $request->validated();

        $homeroom = $planning->assignHomeroom(
            classroom: $classroom,
            teacherId: $validated['teacher_id'],
            role: $validated['role'] ?? 'PRIMARY',
            startDate: $validated['start_date'],
            notes: $validated['notes'] ?? null,
        );

        return ApiResponse::data($homeroom->fresh(['teacher', 'classroom']), 201);
    }
}
