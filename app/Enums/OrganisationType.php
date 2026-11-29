<?php

namespace App\Enums;

enum OrganisationType: string
{
    case School = 'school';
    case Company = 'company';
    case Organisation = 'organisation';
    case Church = 'church';
    case Ngo = 'ngo';
    case Community = 'community';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::School => 'School',
            self::Company => 'Company',
            self::Organisation => 'Organisation',
            self::Church => 'Church',
            self::Ngo => 'NGO',
            self::Community => 'Community',
            self::Other => 'Other group',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $type) => [$type->value => $type->label()])->all();
    }
}
