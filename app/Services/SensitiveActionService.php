<?php
namespace App\Services;use App\Models\User;
class SensitiveActionService{public function ensureAllowed(User $user,?string $identityConfig=null):void{$user=$user->fresh();abort_if($user->isSuspended(),403,'Akaunti hii imesimamishwa.');abort_if($user->review_status==='restricted',403,'Kitendo hiki kinahitaji ukaguzi wa ziada wa akaunti.');if($identityConfig&&config("risk.{$identityConfig}"))abort_unless($user->identityProfile?->verification_status==='verified',403,'Kitendo hiki kinahitaji ukaguzi wa ziada wa akaunti.');}}
