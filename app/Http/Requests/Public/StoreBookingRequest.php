<?php

namespace App\Http\Requests\Public;

use App\Enums\RequestType;
use App\Models\User;
use App\Rules\TurnstileToken;
use App\Services\TurnstileVerifier;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Server-side validation of the five-step booking form (§4.2). Browser checks are only a convenience.
 */
class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Signed-in clients always use their account email, so a request cannot be attached to someone else's address.
     */
    protected function prepareForValidation(): void
    {
        $user = $this->user();

        if ($user instanceof User && $user->isClient()) {
            $this->merge(['contact_email' => $user->email]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [
            'request_type' => ['required', Rule::enum(RequestType::class)],
            'service_id' => [
                'required',
                'integer',
                Rule::exists('services', 'id')->where('is_active', true)->whereNull('deleted_at'),
            ],
            'preferred_date' => ['required', 'date_format:Y-m-d', 'after:today'],
            'alternative_date' => ['nullable', 'date_format:Y-m-d', 'after:today', 'different:preferred_date'],
            'location' => ['required', 'string', 'max:255'],
            'estimated_participants' => ['required', 'integer', 'min:1', 'max:'.config('eyecare.booking.max_participants')],
            'organisation_name' => ['exclude_if:request_type,individual', 'required', 'string', 'max:200'],
            'contact_name' => ['required', 'string', 'max:150'],
            'contact_email' => ['required', 'string', 'email', 'max:255'],
            'contact_phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+()\-\s]{6,30}$/'],
            'requester_notes' => ['nullable', 'string', 'max:2000'],
            'privacy_accepted' => ['accepted'],
        ];

        if (app(TurnstileVerifier::class)->isEnabled()) {
            $rules['cf-turnstile-response'] = ['required', 'string', new TurnstileToken($this->ip())];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'preferred_date.after' => 'The preferred date must be in the future.',
            'alternative_date.after' => 'The alternative date must be in the future.',
            'alternative_date.different' => 'The alternative date must be different from the preferred date.',
            'service_id.exists' => 'Please choose one of the available services.',
            'organisation_name.required' => 'Please enter the name of the school, company or group.',
            'contact_phone.regex' => 'Enter a valid phone number using digits, spaces, +, - or brackets.',
            'privacy_accepted.accepted' => 'Please confirm that you have read the privacy notice.',
            'cf-turnstile-response.required' => 'Please complete the security check.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'request_type' => 'who the screening is for',
            'service_id' => 'service',
            'estimated_participants' => 'number of participants',
            'contact_name' => 'contact name',
            'contact_email' => 'email address',
            'contact_phone' => 'phone number',
            'requester_notes' => 'notes',
        ];
    }
}
