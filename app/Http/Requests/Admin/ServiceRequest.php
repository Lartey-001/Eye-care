<?php

namespace App\Http\Requests\Admin;

use App\Enums\Permission;
use App\Models\Service;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ServiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can(Permission::ManageServices->value);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'slug' => Str::slug((string) ($this->input('slug') ?: $this->input('name'))),
            'sort_order' => $this->input('sort_order') ?? 0,
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $service = $this->route('service');

        return [
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['required', 'string', 'max:160', Rule::unique(Service::class, 'slug')->ignore($service instanceof Service ? $service->id : null)],
            'summary' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'typical_duration_minutes' => ['nullable', 'integer', 'min:5', 'max:1440'],
            'max_participants' => ['nullable', 'integer', 'min:1', 'max:'.config('eyecare.booking.max_participants')],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'slug' => 'web address',
            'typical_duration_minutes' => 'typical duration',
            'max_participants' => 'maximum participants',
            'sort_order' => 'display order',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['slug.unique' => 'Another service already uses this web address. Choose a different name or web address.'];
    }
}
