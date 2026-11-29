<?php

namespace App\Models;

use Database\Factories\ConsentRecordFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Evidence of permission to publish photographs (§4.5). The signed form lives on the private disk.
 */
#[Fillable(['label', 'consent_obtained', 'given_by', 'consent_date', 'form_reference', 'notes'])]
#[Hidden(['form_file_path'])]
class ConsentRecord extends Model
{
    /** @use HasFactory<ConsentRecordFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'consent_obtained' => 'boolean',
            'consent_date' => 'date',
        ];
    }

    /**
     * @return HasMany<GalleryEntry, $this>
     */
    public function galleryEntries(): HasMany
    {
        return $this->hasMany(GalleryEntry::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    /**
     * How the record is shown when choosing it for a new upload.
     */
    public function displayName(): string
    {
        return collect([$this->label ?: 'Consent '.$this->form_reference, $this->consent_date?->format('j M Y'), $this->form_reference])->filter()->unique()->join(' · ');
    }

    /**
     * Every consent detail required by §4.5 has been recorded and consent was given.
     */
    public function isComplete(): bool
    {
        return $this->consent_obtained
            && filled($this->given_by)
            && $this->consent_date !== null
            && filled($this->form_reference);
    }
}
