<?php

namespace App\Models;

use App\Enums\OrganisationType;
use Database\Factories\OrganisationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['name', 'type', 'email', 'phone', 'address', 'town_city', 'region'])]
class Organisation extends Model
{
    /** @use HasFactory<OrganisationFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => OrganisationType::class,
        ];
    }

    /**
     * @return HasMany<OrganisationContact, $this>
     */
    public function contacts(): HasMany
    {
        return $this->hasMany(OrganisationContact::class);
    }

    /**
     * @return HasOne<OrganisationContact, $this>
     */
    public function primaryContact(): HasOne
    {
        return $this->hasOne(OrganisationContact::class)->where('is_primary', true);
    }

    /**
     * @return HasMany<Booking, $this>
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }
}
