<?php

namespace App\Http\Requests\Api\Academic;

use App\Models\Classroom;
use App\Models\TeachingAssignment;
use App\Models\User;
use App\Services\RecordAccessService;
use Illuminate\Foundation\Http\FormRequest;

class TeachingAssignmentTeacherRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $assignment = $this->route('teachingAssignment');

        if (! $user instanceof User || ! $assignment instanceof TeachingAssignment) {
            return false;
        }

        $assignment->loadMissing('classroom');
        $classroom = $assignment->classroom;

        return $classroom instanceof Classroom
            && app(RecordAccessService::class)->canManageClassroom($user, $classroom);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'teacher_id' => ['required', 'uuid', 'exists:teachers,id'],
            'role' => ['nullable', 'string', 'in:LEAD,CO_TEACHER,ASSISTANT,SUBSTITUTE'],
            'start_date' => ['required', 'date'],
            'weekly_jp_share' => ['nullable', 'integer', 'min:1', 'max:60'],
        ];
    }
}
