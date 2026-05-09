<?php

namespace App\Http\Controllers\Api\V1\Academic;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Academic\TeachingAssignmentTeacherRequest;
use App\Models\TeachingAssignment;
use App\Services\AcademicPlanningService;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;

class TeachingAssignmentTeacherController extends Controller
{
    public function __invoke(
        TeachingAssignmentTeacherRequest $request,
        TeachingAssignment $teachingAssignment,
        AcademicPlanningService $planning,
    ): JsonResponse {
        $validated = $request->validated();

        $teacher = $planning->assignTeachingTeacher(
            assignment: $teachingAssignment,
            teacherId: $validated['teacher_id'],
            role: $validated['role'] ?? 'LEAD',
            startDate: $validated['start_date'],
            weeklyJpShare: $validated['weekly_jp_share'] ?? null,
        );

        return ApiResponse::data($teacher->fresh(['teacher', 'teachingAssignment.subject', 'teachingAssignment.classroom']), 201);
    }
}
