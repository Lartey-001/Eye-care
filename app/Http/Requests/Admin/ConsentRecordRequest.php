<?php

namespace App\Http\Requests\Admin;

use App\Enums\Permission;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ConsentRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can(Permission::ManageGallery->value);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'label' => ['required', 'string', 'max:150'],
            'consent_obtained' => ['sometimes', 'boolean'],
            'given_by' => ['nullable', 'string', 'max:200'],
            'consent_date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'form_reference' => ['nullable', 'string', 'max:100'],
            'form_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['label' => 'event name', 'form_file' => 'signed form'];
    }
}
