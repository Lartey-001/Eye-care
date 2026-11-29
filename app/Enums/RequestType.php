<?php

namespace App\Enums;

/**
 * Who a booking request is for (client review document §4.2, stage 1).
 */
enum RequestType: string
{
    case Individual = 'individual';
    case School = 'school';
    case Company = 'company';
    case Organisation = 'organisation';
    case Church = 'church';
    case Ngo = 'ngo';
    case Community = 'community';
    case Other = 'other';

    public function label(): string
    {
        return $this === self::Individual ? 'Individual' : $this->organisationType()->label();
    }

    /**
     * Group requests collect organisation details; individual requests do not.
     */
    public function isGroup(): bool
    {
        return $this !== self::Individual;
    }

    public function organisationType(): ?OrganisationType
    {
        return $this->isGroup() ? OrganisationType::from($this->value) : null;
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $type) => [$type->value => $type->label()])->all();
    }
}
