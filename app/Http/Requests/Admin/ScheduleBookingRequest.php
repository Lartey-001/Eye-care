<?php

namespace App\Http\Requests\Admin;

use App\Enums\Permission;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ScheduleBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can(Permission::ScheduleBooking->value)
            && $this->user()->can(Permission::AssignStaff->value);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'starts_at' => ['required', 'date_format:H:i'],
            'ends_at' => ['required', 'date_format:H:i', 'after:starts_at'],
            'venue' => ['required', 'string', 'max:255'],
            'staff_ids' => ['required', 'array', 'min:1'],
            'staff_ids.*' => ['integer', 'distinct', Rule::exists('staff_profiles', 'id')->where('is_active', true)->whereNull('deleted_at')],
            'allow_conflicts' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'staff_ids.required' => 'Assign at least one staff member.',
            'staff_ids.*.exists' => 'Only active staff members can be assigned.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'starts_at' => 'start time',
            'ends_at' => 'end time',
            'staff_ids' => 'staff',
        ];
    }
}
