<?php

namespace App\Http\Requests\Api\Academic;

use App\Models\AcademicPeriod;
use App\Models\Teacher;
use App\Models\User;
use App\Services\RecordAccessService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

class TeacherScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $teacher = $this->route('teacher');

        return $user instanceof User
            && $teacher instanceof Teacher
            && app(RecordAccessService::class)->canViewTeacher($user, $teacher);
    }

    /**
     * @return array<string, array<int, string|Exists>>
     */
    public function rules(): array
    {
        return [
            'period_id' => ['nullable', 'uuid', Rule::exists(AcademicPeriod::class, 'id')],
            'lead_only' => ['nullable', 'boolean'],
        ];
    }

    public function periodId(): ?string
    {
        $periodId = $this->validated('period_id');

        return filled($periodId) ? (string) $periodId : null;
    }

    public function leadOnly(): bool
    {
        return $this->boolean('lead_only');
    }
}
