<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasMany;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'phone',
        'phone_verified_at',
        'risk_level','risk_assessed_at','review_status','suspension_reason','suspended_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'password' => 'hashed',
            'risk_assessed_at'=>'datetime','suspended_at'=>'datetime',
        ];
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class);
    }

    public function verificationRequests(): HasMany
    {
        return $this->hasMany(AddressVerificationRequest::class);
    }

    public function phoneVerificationCodes(): HasMany
    {
        return $this->hasMany(PhoneVerificationCode::class);
    }

    public function smsMessages(): HasMany { return $this->hasMany(SmsMessage::class); }
    public function incomingTransfers(): HasMany { return $this->hasMany(AddressTransferRequest::class, 'to_user_id'); }
    public function identityProfile(): \Illuminate\Database\Eloquent\Relations\HasOne { return $this->hasOne(IdentityProfile::class); }
    public function securityEvents(): HasMany { return $this->hasMany(SecurityEvent::class); }
    public function isSuspended(): bool { return $this->review_status === 'suspended'; }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }
}
