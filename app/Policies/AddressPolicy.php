<?php

namespace App\Policies;

use App\Models\Address;
use App\Models\User;

class AddressPolicy
{
    public function view(User $user, Address $address): bool
    {
        return $user->isAdmin() || $address->user_id === $user->id;
    }

    public function claim(User $user, Address $address): bool
    {
        return $address->user_id === null && $address->status === 'active';
    }

    public function requestVerification(User $user, Address $address): bool
    {
        return $address->user_id === $user->id && $address->status === 'active';
    }

    public function updateMetadata(User $user, Address $address): bool { return $user->isAdmin() || $address->user_id === $user->id; }
    public function archive(User $user, Address $address): bool { return ($user->isAdmin() || $address->user_id === $user->id) && $address->status === 'active' && (!$address->verified || $user->isAdmin()); }
    public function initiateTransfer(User $user, Address $address): bool { return $address->user_id === $user->id && $address->status === 'active'; }
    public function requestCorrection(User $user, Address $address): bool { return $address->user_id === $user->id && $address->status === 'active'; }
}
