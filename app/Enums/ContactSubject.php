<?php

namespace App\Enums;

/**
 * Topics offered on the public contact form.
 */
enum ContactSubject: string
{
    case General = 'general';
    case ScreeningRequest = 'screening_request';
    case ExistingRequest = 'existing_request';
    case Partnership = 'partnership';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::General => 'General enquiry',
            self::ScreeningRequest => 'Request a screening',
            self::ExistingRequest => 'Question about an existing request',
            self::Partnership => 'Partnership or programme',
            self::Other => 'Something else',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $subject) => [$subject->value => $subject->label()])->all();
    }
}
