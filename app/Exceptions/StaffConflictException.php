<?php

namespace App\Exceptions;

use App\Models\Booking;
use App\Models\StaffProfile;
use Illuminate\Support\Collection;
use RuntimeException;

/**
 * Raised when scheduling would give a staff member overlapping activities and the administrator
 * has not chosen to assign them anyway (§4.4 "warning when a staff member is assigned to overlapping activities").
 */
class StaffConflictException extends RuntimeException
{
    /**
     * @param  Collection<int, array{staff: StaffProfile, booking: Booking}>  $conflicts
     */
    public function __construct(public readonly Collection $conflicts)
    {
        parent::__construct('One or more staff members are already assigned to an overlapping activity.');
    }
}
