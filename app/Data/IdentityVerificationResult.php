<?php
namespace App\Data;final readonly class IdentityVerificationResult{public function __construct(public bool $success,public bool $verified,public string $provider,public ?string $referenceId=null,public string $status='unverified',public ?string $errorCode=null,public ?string $errorMessage=null,public array $metadata=[]){}}
