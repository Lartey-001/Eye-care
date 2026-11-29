<?php

namespace App\Http\Requests\Admin;

use App\Enums\OrganisationType;
use App\Enums\Permission;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OrganisationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can(Permission::ManageOrganisations->value);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:200'],
            'type' => ['required', Rule::enum(OrganisationType::class)],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+()\-\s]{6,30}$/'],
            'address' => ['nullable', 'string', 'max:255'],
            'town_city' => ['nullable', 'string', 'max:120'],
            'region' => ['nullable', 'string', 'max:120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['phone.regex' => 'Enter a valid phone number using digits, spaces, +, - or brackets.'];
    }
}
