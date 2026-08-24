<?php
namespace App\Contracts;use App\Data\IdentityVerificationResult;
interface IdentityProviderInterface{public function providerName():string;public function isConfigured():bool;public function verifyIdentity(array $identity):IdentityVerificationResult;}
