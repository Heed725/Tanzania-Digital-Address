<?php

namespace App\Services;

use App\Models\Address;
use App\Models\User;

class AddressNotificationService
{
    public function __construct(private readonly SmsService $smsService) {}

    public function sendVerificationSubmitted(Address $address): void
    {
        $this->send($address, 'address_verification_submitted', "Ombi la uthibitisho wa anwani {$address->digital_address} limepokelewa.");
    }

    public function sendVerificationApproved(Address $address): void
    {
        $this->send($address, 'address_verification_approved', "Anwani yako {$address->digital_address} imethibitishwa. ".url('/a/'.$address->digital_address));
    }

    public function sendVerificationRejected(Address $address): void
    {
        $this->send($address, 'address_verification_rejected', "Ombi la uthibitisho wa anwani {$address->digital_address} halijakubaliwa. Ingia kwenye akaunti yako kuona maelezo.");
    }

    public function sendTransferRequested(Address $address, User $recipient): void { $this->sendTo($recipient, 'address_transfer_requested', "Ombi la kupokea anwani {$address->digital_address} limewasilishwa. Ingia kwenye akaunti yako."); }
    public function sendTransferAccepted(Address $address, User $sender): void { $this->sendTo($sender, 'address_transfer_accepted', "Uhamisho wa anwani {$address->digital_address} umekubaliwa na unasubiri admin."); }
    public function sendTransferApproved(Address $address, User $recipient): void { $this->sendTo($recipient, 'address_transfer_approved', "Umiliki wa anwani {$address->digital_address} umehamishwa kwako."); }
    public function sendTransferRejected(Address $address, User $user): void { $this->sendTo($user, 'address_transfer_rejected', "Uhamisho wa anwani {$address->digital_address} haujakamilika. Ingia kuona hali."); }
    public function sendIdentitySubmitted(User $user): void { $this->sendTo($user,'identity_verification_submitted','Ombi la uthibitisho wa utambulisho limepokelewa.'); }
    public function sendIdentityApproved(User $user): void { $this->sendTo($user,'identity_verification_approved','Utambulisho wa akaunti yako umethibitishwa.'); }
    public function sendIdentityRejected(User $user): void { $this->sendTo($user,'identity_verification_rejected','Ombi la uthibitisho wa utambulisho halijakubaliwa. Ingia kuona maelezo.'); }
    public function sendAccountSuspended(User $user): void { $this->sendTo($user,'account_suspended','Akaunti yako inahitaji ukaguzi wa msimamizi.'); }

    private function send(Address $address, string $type, string $message): void
    {
        $owner = $address->owner;
        if (!$owner?->phone || !$owner->phone_verified_at) return;
        $this->smsService->queue($owner->phone, $message, $type, $owner);
    }

    private function sendTo(User $user, string $type, string $message): void { if ($user->phone && $user->phone_verified_at) $this->smsService->queue($user->phone, $message, $type, $user); }
}
