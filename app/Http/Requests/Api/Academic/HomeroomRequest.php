<?php

namespace App\Http\Requests\Api\Academic;

use App\Models\Classroom;
use App\Models\User;
use App\Services\RecordAccessService;
use Illuminate\Foundation\Http\FormRequest;

class HomeroomRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $classroom = $this->route('classroom');

        return $user instanceof User
            && $classroom instanceof Classroom
            && app(RecordAccessService::class)->canManageClassroom($user, $classroom);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'teacher_id' => ['required', 'uuid', 'exists:teachers,id'],
            'role' => ['nullable', 'string', 'in:PRIMARY,CO_HOMEROOM'],
            'start_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
