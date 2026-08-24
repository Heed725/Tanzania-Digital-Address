<?php
namespace App\Policies;
use App\Models\AddressTransferRequest;
use App\Models\User;
class AddressTransferRequestPolicy
{
    public function view(User $user, AddressTransferRequest $transfer): bool{return $user->isAdmin()||in_array($user->id,[$transfer->from_user_id,$transfer->to_user_id],true);}
    public function accept(User $user, AddressTransferRequest $transfer): bool{return $transfer->to_user_id===$user->id&&$transfer->status==='pending'&&$user->phone_verified_at!==null;}
    public function reject(User $user, AddressTransferRequest $transfer): bool{return $this->accept($user,$transfer);}
    public function cancel(User $user, AddressTransferRequest $transfer): bool{return $transfer->from_user_id===$user->id&&in_array($transfer->status,['pending','accepted'],true);}
}
