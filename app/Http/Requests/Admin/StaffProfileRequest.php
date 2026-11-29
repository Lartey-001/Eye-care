<?php

namespace App\Http\Requests\Admin;

use App\Enums\Permission;
use App\Models\StaffProfile;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StaffProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can(Permission::ManageStaff->value);
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['email' => mb_strtolower(trim((string) $this->input('email')))]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $staff = $this->route('staff');

        return [
            'name' => ['required', 'string', 'max:150'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique(StaffProfile::class, 'email')->ignore($staff instanceof StaffProfile ? $staff->id : null)->whereNull('deleted_at'),
            ],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+()\-\s]{6,30}$/'],
            'job_title' => ['nullable', 'string', 'max:120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.unique' => 'Another staff member already uses this email address.',
            'phone.regex' => 'Enter a valid phone number using digits, spaces, +, - or brackets.',
        ];
    }
}
