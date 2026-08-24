<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SmsMessage extends Model
{
    public const TYPES = ['phone_verification_otp', 'address_verification_submitted', 'address_verification_approved', 'address_verification_rejected', 'address_transfer_requested', 'address_transfer_accepted', 'address_transfer_approved', 'address_transfer_rejected', 'identity_verification_submitted', 'identity_verification_approved', 'identity_verification_rejected', 'account_suspended'];
    public const STATUSES = ['queued', 'sending', 'sent', 'delivered', 'failed'];

    protected $fillable = ['user_id', 'phone', 'message_type', 'provider', 'provider_message_id', 'status', 'attempts', 'last_error', 'sent_at', 'delivered_at', 'failed_at', 'metadata'];
    protected $casts = ['metadata' => 'array', 'sent_at' => 'datetime', 'delivered_at' => 'datetime', 'failed_at' => 'datetime'];

    public function user(): BelongsTo { return $this->belongsTo(User::class); }

    public function maskedPhone(): string
    {
        $length = strlen($this->phone);
        return $length < 8 ? '***' : substr($this->phone, 0, 5).'****'.substr($this->phone, -3);
    }
}
