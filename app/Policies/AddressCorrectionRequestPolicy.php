<?php
namespace App\Policies;
use App\Models\AddressCorrectionRequest;
use App\Models\User;
class AddressCorrectionRequestPolicy
{
    public function view(User $user, AddressCorrectionRequest $request): bool{return $user->isAdmin()||$request->user_id===$user->id;}
}
