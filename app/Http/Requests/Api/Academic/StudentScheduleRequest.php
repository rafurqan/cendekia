<?php

namespace App\Http\Requests\Api\Academic;

use App\Models\AcademicPeriod;
use App\Models\Student;
use App\Models\User;
use App\Services\RecordAccessService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

class StudentScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $student = $this->route('student');

        return $user instanceof User
            && $student instanceof Student
            && app(RecordAccessService::class)->canViewStudent($user, $student);
    }

    /**
     * @return array<string, array<int, string|Exists>>
     */
    public function rules(): array
    {
        return [
            'period_id' => ['nullable', 'uuid', Rule::exists(AcademicPeriod::class, 'id')],
        ];
    }

    public function periodId(): ?string
    {
        $periodId = $this->validated('period_id');

        return filled($periodId) ? (string) $periodId : null;
    }
}
