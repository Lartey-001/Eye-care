<?php

namespace App\Http\Requests\Admin;

use App\Enums\Permission;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Status changes that require a reason (§5): decline, postpone, cancel, did not proceed.
 * The route's {action} decides which permission applies.
 */
class BookingReasonRequest extends FormRequest
{
    /**
     * @var array<string, Permission>
     */
    public const PERMISSIONS = [
        'decline' => Permission::ReviewBooking,
        'postpone' => Permission::UpdateBooking,
        'cancel' => Permission::UpdateBooking,
        'did-not-proceed' => Permission::CompleteBooking,
    ];

    public function authorize(): bool
    {
        $permission = self::PERMISSIONS[$this->route('action')] ?? null;

        return $permission !== null && $this->user()->can($permission->value);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'min:3', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['reason' => 'reason'];
    }
}
