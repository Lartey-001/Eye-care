<?php

namespace App\Http\Requests\Admin;

use App\Enums\Permission;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ProposeAlternativeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can(Permission::ReviewBooking->value);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'proposed_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'starts_at' => ['nullable', 'date_format:H:i', 'required_with:ends_at'],
            'ends_at' => ['nullable', 'date_format:H:i', 'after:starts_at'],
            'venue' => ['nullable', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'proposed_date' => 'proposed date',
            'starts_at' => 'start time',
            'ends_at' => 'end time',
            'message' => 'message to the requester',
        ];
    }
}
