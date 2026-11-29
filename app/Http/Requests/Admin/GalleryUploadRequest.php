<?php

namespace App\Http\Requests\Admin;

use App\Enums\Permission;
use App\Models\ConsentRecord;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * One upload batch (§4.5): the consent is chosen or recorded once, then any number of photographs.
 */
class GalleryUploadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can(Permission::ManageGallery->value);
    }

    /**
     * @return array<string, ValidationRule|Closure|array<mixed>|string>
     */
    public function rules(): array
    {
        $newConsent = $this->input('consent_mode') === 'new';
        $maxKb = config('eyecare.gallery.max_upload_kb');

        return [
            'consent_mode' => ['required', Rule::in(['existing', 'new'])],

            'consent_record_id' => [
                Rule::requiredIf(! $newConsent),
                'nullable',
                'integer',
                Rule::exists('consent_records', 'id'),
                function (string $attribute, mixed $value, Closure $fail) use ($newConsent): void {
                    if (! $newConsent && $value && ! ConsentRecord::find($value)?->isComplete()) {
                        $fail('That consent record is incomplete. Complete it first, or record the consent here.');
                    }
                },
            ],

            'consent_label' => [Rule::requiredIf($newConsent), 'nullable', 'string', 'max:150'],
            // "accepted" is an implicit rule (it runs even when the field is absent), so skip it when reusing a record.
            'consent_obtained' => $newConsent ? ['required', 'accepted'] : ['exclude'],
            'consent_given_by' => [Rule::requiredIf($newConsent), 'nullable', 'string', 'max:200'],
            'consent_date' => [Rule::requiredIf($newConsent), 'nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'consent_form_reference' => [Rule::requiredIf($newConsent), 'nullable', 'string', 'max:100'],
            'consent_form_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],

            'gallery_category_id' => ['nullable', 'integer', Rule::exists('gallery_categories', 'id')],
            'title' => ['nullable', 'string', 'max:120'],
            'caption' => ['nullable', 'string', 'max:500'],
            'event_date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'event_location' => ['nullable', 'string', 'max:150'],
            'show_event_details' => ['sometimes', 'boolean'],
            'minors_pictured' => ['required', 'boolean'],
            'publish_now' => ['sometimes', 'boolean'],

            'photos' => ['required', 'array', 'min:1', 'max:'.config('eyecare.gallery.max_batch')],
            'photos.*' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.$maxKb, 'dimensions:min_width=300,min_height=200'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $maxMb = (int) round(config('eyecare.gallery.max_upload_kb') / 1024);

        return [
            'consent_obtained.required' => 'Confirm that consent to publish has been obtained.',
            'consent_obtained.accepted' => 'Confirm that consent to publish has been obtained.',
            'consent_record_id.required' => 'Choose the consent record that covers these photographs.',
            'minors_pictured.required' => 'Say whether children are pictured.',
            'photos.required' => 'Choose at least one photograph.',
            'photos.max' => 'Upload at most :max photographs at a time.',
            'photos.*.image' => 'Each file must be a photograph (JPEG, PNG or WebP).',
            'photos.*.mimes' => 'Each file must be a JPEG, PNG or WebP photograph. iPhone HEIC photos must be exported as JPEG first.',
            'photos.*.max' => "Each photograph must be {$maxMb} MB or smaller.",
            'photos.*.dimensions' => 'Each photograph must be at least 300 × 200 pixels.',
            'photos.*.uploaded' => "A photograph could not be uploaded. It may be larger than {$maxMb} MB.",
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'consent_label' => 'event name',
            'consent_given_by' => 'consent given by',
            'consent_date' => 'consent date',
            'consent_form_reference' => 'consent form reference',
            'consent_form_file' => 'signed form',
            'gallery_category_id' => 'category',
        ];
    }
}
