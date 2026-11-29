<?php

namespace App\Http\Requests\Public;

use App\Enums\ContactSubject;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ContactEnquiryRequest extends FormRequest
{
    /**
     * Anyone may send an enquiry; abuse is limited by rate limiting and the honeypot field.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+()\-\s]{6,30}$/'],
            'organisation' => ['nullable', 'string', 'max:200'],
            'subject' => ['required', Rule::enum(ContactSubject::class)],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
            // Honeypot: hidden from people, often filled in by bots. Checked in the controller.
            'website' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.regex' => 'Enter a valid phone number using digits, spaces, +, - or brackets.',
            'message.min' => 'Please tell us a little more (at least 10 characters).',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'email' => 'email address',
            'phone' => 'phone number',
        ];
    }

    public function isLikelySpam(): bool
    {
        return filled($this->input('website'));
    }
}
