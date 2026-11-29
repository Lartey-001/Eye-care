<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Organisation;
use App\Models\User;

/**
 * Clients manage only organisations they are a contact for; administrators with the permission manage all.
 */
class OrganisationPolicy
{
    public function update(User $user, Organisation $organisation): bool
    {
        if ($user->can(Permission::ManageOrganisations->value)) {
            return true;
        }

        return $user->isClient() && $organisation->contacts()->where('user_id', $user->id)->exists();
    }
}
