<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Allocates unique booking references such as EC-2026-0142 (§4.2).
 *
 * One counter row per year in `booking_reference_sequences` is locked with SELECT … FOR UPDATE,
 * so concurrent submissions can never receive the same number. Numbers are padded to four
 * digits and simply grow longer after 9999.
 */
class BookingReferenceGenerator
{
    /**
     * Allocate the next reference. Must be called inside the transaction that stores the booking,
     * so a failed submission releases the lock without leaving a half-saved booking.
     */
    public function next(?int $year = null): string
    {
        $year ??= (int) now()->format('Y');

        DB::table('booking_reference_sequences')->insertOrIgnore([
            'year' => $year,
            'last_number' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $lastNumber = (int) DB::table('booking_reference_sequences')
            ->where('year', $year)
            ->lockForUpdate()
            ->value('last_number');

        $number = $lastNumber + 1;

        DB::table('booking_reference_sequences')
            ->where('year', $year)
            ->update(['last_number' => $number, 'updated_at' => now()]);

        return sprintf('%s-%d-%04d', config('eyecare.booking.reference_prefix'), $year, $number);
    }
}
