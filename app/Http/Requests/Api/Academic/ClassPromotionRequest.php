<?php

namespace App\Http\Requests\Api\Academic;

use App\Enums\PermissionName;
use App\Models\AcademicPeriod;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class ClassPromotionRequest extends FormRequest
{
    protected ?AcademicPeriod $sourcePeriod = null;

    protected ?AcademicPeriod $targetPeriod = null;

    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->can(PermissionName::AcademicManage->value);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'source_period_id' => ['required', 'uuid', 'exists:academic_periods,id'],
            'target_period_id' => ['required', 'uuid', 'exists:academic_periods,id'],
            'decisions' => ['nullable', 'array'],
            'decisions.*' => ['array'],
            'decisions.*.decision' => ['nullable', 'string', 'in:PROMOTE,REPEAT,GRADUATE,SKIP'],
            'decisions.*.target_classroom_id' => ['nullable', 'uuid', 'exists:classrooms,id'],
        ];
    }

    public function sourcePeriod(): AcademicPeriod
    {
        return $this->sourcePeriod ??= AcademicPeriod::query()
            ->findOrFail((string) $this->validated('source_period_id'));
    }

    public function targetPeriod(): AcademicPeriod
    {
        return $this->targetPeriod ??= AcademicPeriod::query()
            ->findOrFail((string) $this->validated('target_period_id'));
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function decisions(): array
    {
        $decisions = $this->validated('decisions', []);

        return is_array($decisions) ? $decisions : [];
    }
}
