<?php

namespace App\Http\Requests\Admin;

use App\Enums\Permission;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GalleryEntryRequest extends FormRequest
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
            'title' => ['required', 'string', 'max:150'],
            'caption' => ['nullable', 'string', 'max:500'],
            'gallery_category_id' => ['nullable', 'integer', Rule::exists('gallery_categories', 'id')],
            'consent_record_id' => ['nullable', 'integer', Rule::exists('consent_records', 'id')],
            'event_date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'event_location' => ['nullable', 'string', 'max:150'],
            'show_event_details' => ['sometimes', 'boolean'],
            'minors_pictured' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['gallery_category_id' => 'category', 'consent_record_id' => 'consent record'];
    }
}
