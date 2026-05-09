<?php

namespace App\Http\Requests\Api\Academic;

use App\Models\AcademicPeriod;
use App\Models\Classroom;
use App\Models\User;
use App\Services\RecordAccessService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

class ClassScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $classroom = $this->route('classroom');

        return $user instanceof User
            && $classroom instanceof Classroom
            && app(RecordAccessService::class)->canViewClassroom($user, $classroom);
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
