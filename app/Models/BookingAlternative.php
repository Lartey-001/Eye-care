<?php

namespace App\Models;

use App\Enums\AlternativeStatus;
use Database\Factories\BookingAlternativeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\URL;

/**
 * A date or arrangement proposed by the company, awaiting the requester's acceptance.
 */
#[Fillable(['proposed_date', 'starts_at', 'ends_at', 'venue', 'message'])]
class BookingAlternative extends Model
{
    /** @use HasFactory<BookingAlternativeFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'pending',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'proposed_date' => 'date',
            'status' => AlternativeStatus::class,
            'responded_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Booking, $this>
     */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function proposer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'proposed_by');
    }

    public function isPending(): bool
    {
        return $this->status === AlternativeStatus::Pending;
    }

    /**
     * Signed, expiring link where the requester accepts or declines this proposal.
     * Possession of the link (sent to the requester's email) is the proof of identity for guests.
     */
    public function responseUrl(): string
    {
        return URL::temporarySignedRoute(
            'booking.alternative.show',
            $this->created_at->addDays(config('eyecare.booking.alternative_response_days')),
            ['alternative' => $this->getKey()],
        );
    }

    public function timeRange(): ?string
    {
        if (! $this->starts_at) {
            return null;
        }

        return substr($this->starts_at, 0, 5).($this->ends_at ? ' – '.substr($this->ends_at, 0, 5) : '');
    }
}
