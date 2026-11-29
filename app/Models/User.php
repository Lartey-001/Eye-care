<?php

namespace App\Models;

use App\Enums\Permission;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable, TwoFactorAuthenticatable;

    /**
     * In-memory defaults matching the database column defaults.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_active' => true,
        'last_login_at' => null,
        'two_factor_secret' => null,
        'two_factor_recovery_codes' => null,
        'two_factor_confirmed_at' => null,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    /**
     * @return HasOne<ClientProfile, $this>
     */
    public function clientProfile(): HasOne
    {
        return $this->hasOne(ClientProfile::class);
    }

    /**
     * Bookings owned by this client account.
     *
     * @return HasMany<Booking, $this>
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /**
     * Organisations this user is a contact for.
     *
     * @return HasMany<OrganisationContact, $this>
     */
    public function organisationContacts(): HasMany
    {
        return $this->hasMany(OrganisationContact::class);
    }

    /**
     * @return HasOne<StaffProfile, $this>
     */
    public function staffProfile(): HasOne
    {
        return $this->hasOne(StaffProfile::class);
    }

    /**
     * Active accounts that review booking requests and receive booking alerts.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function bookingReviewers(Builder $query): void
    {
        $query->permission(Permission::ViewAnyBooking->value)->where('is_active', true);
    }

    /**
     * The user's primary role, or null if none has been assigned.
     */
    public function primaryRole(): ?UserRole
    {
        foreach (UserRole::cases() as $role) {
            if ($this->hasRole($role->value)) {
                return $role;
            }
        }

        return null;
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(UserRole::Admin->value);
    }

    public function isClient(): bool
    {
        return $this->hasRole(UserRole::Client->value);
    }

    public function hasConfirmedTwoFactor(): bool
    {
        return $this->two_factor_secret !== null && $this->two_factor_confirmed_at !== null;
    }

    /**
     * Whether the user may pass the `verified` middleware.
     *
     * While account email verification is switched off (config eyecare.email_verification.enabled),
     * every account is treated as verified. Code that must rely on a genuinely confirmed address
     * (e.g. linking guest bookings) must check email_verified_at directly via hasConfirmedEmail().
     */
    public function hasVerifiedEmail(): bool
    {
        if (! config('eyecare.email_verification.enabled')) {
            return true;
        }

        return $this->hasConfirmedEmail();
    }

    /**
     * The address has actually been confirmed through a verification link.
     */
    public function hasConfirmedEmail(): bool
    {
        return $this->email_verified_at !== null;
    }

    /**
     * Send the verification email only while account verification is switched on.
     */
    public function sendEmailVerificationNotification(): void
    {
        if (config('eyecare.email_verification.enabled')) {
            parent::sendEmailVerificationNotification();
        }
    }
}
