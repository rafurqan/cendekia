<?php

namespace App\Http\Requests\Api\Academic;

use App\Enums\PermissionName;
use App\Models\StaffInstitution;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class StoreAcademicYearRequest extends FormRequest
{
    protected ?StaffInstitution $institution = null;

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
            'institution_id' => ['required', 'uuid', 'exists:staff_institutions,id'],
            'name' => ['required', 'string', 'max:32'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'is_active' => ['boolean'],
        ];
    }

    public function institution(): StaffInstitution
    {
        return $this->institution ??= StaffInstitution::query()
            ->findOrFail((string) $this->validated('institution_id'));
    }
}
