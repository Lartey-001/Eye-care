<?php

namespace App\Models;

use App\Enums\AlternativeStatus;
use App\Enums\BookingStatus;
use App\Enums\OrganisationType;
use App\Enums\RequestType;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Database\Factories\BookingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

/**
 * A screening request and, once agreed, the activity it describes.
 *
 * Status, ownership, verification and schedule columns are intentionally not mass assignable:
 * they change only through the booking services, which enforce the workflow rules.
 */
#[Fillable([
    'request_type',
    'service_id',
    'contact_name',
    'contact_email',
    'contact_phone',
    'organisation_name',
    'organisation_type',
    'preferred_date',
    'alternative_date',
    'location',
    'estimated_participants',
    'requester_notes',
])]
class Booking extends Model
{
    /** @use HasFactory<BookingFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'request_type' => RequestType::class,
            'status' => BookingStatus::class,
            'organisation_type' => OrganisationType::class,
            'status_changed_at' => 'datetime',
            'preferred_date' => 'date',
            'alternative_date' => 'date',
            'estimated_participants' => 'integer',
            'privacy_accepted_at' => 'datetime',
            'verified_at' => 'datetime',
            'verification_sent_at' => 'datetime',
            'scheduled_date' => 'date',
            'reminder_sent_at' => 'datetime',
        ];
    }

    /**
     * On-demand notification route to the person who made the request (they may have no account).
     */
    public function requesterNotifiable(): AnonymousNotifiable
    {
        return Notification::route('mail', [$this->contact_email => $this->contact_name]);
    }

    /**
     * The proposal currently waiting for the requester's answer, if any.
     *
     * @return HasOne<BookingAlternative, $this>
     */
    public function pendingAlternative(): HasOne
    {
        return $this->hasOne(BookingAlternative::class)->where('status', AlternativeStatus::Pending->value)->latestOfMany();
    }

    /**
     * Human-readable time range of the agreed schedule, e.g. "09:00 – 13:00".
     */
    public function timeRange(): ?string
    {
        if (! $this->starts_at) {
            return null;
        }

        return substr($this->starts_at, 0, 5).($this->ends_at ? ' – '.substr($this->ends_at, 0, 5) : '');
    }

    /**
     * Start of the agreed activity as a date-time, when both date and time are known.
     */
    public function startsAtDateTime(): ?CarbonImmutable
    {
        if (! $this->scheduled_date || ! $this->starts_at) {
            return null;
        }

        return CarbonImmutable::parse($this->scheduled_date->toDateString().' '.$this->starts_at);
    }

    /**
     * The client account that owns this booking (null for guest requests until linked).
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Organisation, $this>
     */
    public function organisation(): BelongsTo
    {
        return $this->belongsTo(Organisation::class);
    }

    /**
     * @return BelongsTo<Service, $this>
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class)->withTrashed();
    }

    /**
     * @return HasMany<BookingStatusHistory, $this>
     */
    public function statusHistories(): HasMany
    {
        return $this->hasMany(BookingStatusHistory::class)->orderBy('created_at')->orderBy('id');
    }

    /**
     * @return HasMany<BookingAlternative, $this>
     */
    public function alternatives(): HasMany
    {
        return $this->hasMany(BookingAlternative::class)->latest('id');
    }

    /**
     * @return BelongsToMany<StaffProfile, $this>
     */
    public function staff(): BelongsToMany
    {
        return $this->belongsToMany(StaffProfile::class, 'booking_staff')
            ->withPivot(['assigned_by', 'role_on_activity'])
            ->withTimestamps();
    }

    /**
     * @return HasOne<ScreeningOutcome, $this>
     */
    public function screeningOutcome(): HasOne
    {
        return $this->hasOne(ScreeningOutcome::class);
    }

    /**
     * @return HasOne<Feedback, $this>
     */
    public function feedback(): HasOne
    {
        return $this->hasOne(Feedback::class);
    }

    /**
     * @return HasMany<NotificationLog, $this>
     */
    public function notificationLogs(): HasMany
    {
        return $this->hasMany(NotificationLog::class);
    }

    /**
     * Requests whose email address has been verified (the only ones administrators review).
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function verified(Builder $query): void
    {
        $query->whereNotNull('verified_at');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withStatus(Builder $query, BookingStatus ...$statuses): void
    {
        $query->whereIn('status', array_map(fn (BookingStatus $status) => $status->value, $statuses));
    }

    /**
     * When the current email-confirmation link stops working: the configured number of days after the latest
     * link was sent (older requests without that timestamp count from submission).
     */
    public function verificationExpiresAt(): CarbonInterface
    {
        return ($this->verification_sent_at ?? $this->created_at)->copy()->addDays((int) config('eyecare.booking.guest_verification.expires_after_days'));
    }

    public function isVerified(): bool
    {
        return $this->verified_at !== null;
    }

    public function isGroupRequest(): bool
    {
        return $this->request_type->isGroup();
    }

    /**
     * Name shown in lists: the organisation for group requests, otherwise the contact person.
     */
    public function displayName(): string
    {
        return $this->isGroupRequest() && filled($this->organisation_name)
            ? $this->organisation_name
            : $this->contact_name;
    }

    /**
     * Whether the requester may still cancel online (decision D-07, development default):
     * any open status, until `client_cancellation_hours` before the agreed activity.
     * Without an agreed date (Pending Review, Awaiting Client Response, Postponed) cancelling is always possible.
     */
    public function clientCanCancel(): bool
    {
        if (! $this->status->canTransitionTo(BookingStatus::Cancelled)) {
            return false;
        }

        $deadline = $this->clientCancellationDeadline();

        return $deadline === null || now()->lt($deadline);
    }

    /**
     * Latest moment the requester can cancel online, or null when there is no agreed date yet.
     */
    public function clientCancellationDeadline(): ?CarbonImmutable
    {
        if (! in_array($this->status, BookingStatus::onCalendar(), true) || ! $this->scheduled_date) {
            return null;
        }

        $start = $this->startsAtDateTime() ?? CarbonImmutable::parse($this->scheduled_date->toDateString());

        return $start->subHours(config('eyecare.booking.client_cancellation_hours'));
    }

    /**
     * Feedback can be given once, after the activity was completed.
     */
    public function acceptsFeedback(): bool
    {
        return $this->status === BookingStatus::Completed && ! $this->feedback()->exists();
    }

    /**
     * Signed, expiring link to the feedback form, for requesters without an account (Q-09).
     */
    public function feedbackUrl(): string
    {
        return URL::temporarySignedRoute(
            'feedback.show',
            now()->addDays(config('eyecare.booking.feedback_link_days')),
            ['booking' => $this->reference],
        );
    }
}
