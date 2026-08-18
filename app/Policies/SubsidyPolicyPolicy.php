<?php

namespace App\Policies;

use App\Models\SubsidyPolicy;
use App\Models\User;

class SubsidyPolicyPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role?->canManagePolicies() === true;
    }

    public function view(User $user, SubsidyPolicy $policy): bool
    {
        return $user->role?->canManagePolicies() === true;
    }

    public function create(User $user): bool
    {
        return $user->role?->canManagePolicies() === true;
    }

    public function update(User $user, SubsidyPolicy $policy): bool
    {
        return $user->role?->canManagePolicies() === true && $policy->status->value === 'draft';
    }

    public function manageFields(User $user, SubsidyPolicy $policy): bool
    {
        return $this->update($user, $policy);
    }

    public function retire(User $user, SubsidyPolicy $policy): bool
    {
        return $user->role?->canManagePolicies() === true && $policy->status->value === 'published';
    }
}
