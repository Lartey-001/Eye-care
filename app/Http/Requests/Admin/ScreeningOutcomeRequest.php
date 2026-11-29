<?php

namespace App\Http\Requests\Admin;

use App\Enums\Permission;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Aggregate figures for a completed activity (§4.4, D-12). Individual results are never collected.
 */
class ScreeningOutcomeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can(Permission::RecordOutcomes->value);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'people_screened' => ['required', 'integer', 'min:0', 'max:'.config('eyecare.booking.max_participants')],
            'referrals_made' => ['required', 'integer', 'min:0', 'lte:people_screened'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['referrals_made.lte' => 'Referrals cannot be more than the number of people screened.'];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['people_screened' => 'people screened', 'referrals_made' => 'people referred'];
    }
}
