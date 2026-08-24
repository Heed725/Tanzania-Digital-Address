<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;

class Address extends Model
{
    protected static function booted(): void
    {
        static::saved(fn (Address $address) => Cache::forget('public_address:'.strtolower($address->digital_address)));
        static::deleted(fn (Address $address) => Cache::forget('public_address:'.strtolower($address->digital_address)));
    }
    public const TYPES = ['residential', 'business', 'office', 'institution', 'other'];
    public const TYPE_LABELS = ['residential'=>'Makazi','business'=>'Biashara','office'=>'Ofisi','institution'=>'Taasisi','other'=>'Nyingine'];
    protected $fillable = [
        'digital_address', 'code_suffix', 'source_type', 'latitude', 'longitude', 'user_id',
        'latitude_key', 'longitude_key', 'region', 'district', 'ward', 'neighbourhood',
        'road', 'postcode', 'display_name', 'gps_accuracy', 'status', 'verified', 'verification_status', 'verified_at',
        'address_type', 'label', 'building_name', 'unit_number', 'floor_number', 'unit_is_public',
        'superseded_by_address_id', 'replaces_address_id', 'archived_at',
    ];

    protected $casts = [
        'latitude' => 'float',
        'longitude' => 'float',
        'gps_accuracy' => 'float',
        'verified' => 'boolean',
        'created_at' => 'datetime',
        'verified_at' => 'datetime',
        'archived_at' => 'datetime', 'unit_is_public' => 'boolean',
    ];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function verificationRequests(): HasMany
    {
        return $this->hasMany(AddressVerificationRequest::class);
    }

    public function auditLogs(): HasMany { return $this->hasMany(AddressAuditLog::class); }
    public function transferRequests(): HasMany { return $this->hasMany(AddressTransferRequest::class); }
    public function correctionRequests(): HasMany { return $this->hasMany(AddressCorrectionRequest::class); }
    public function supersededBy(): BelongsTo { return $this->belongsTo(self::class, 'superseded_by_address_id'); }
    public function replaces(): BelongsTo { return $this->belongsTo(self::class, 'replaces_address_id'); }

    public function isClaimed(): bool
    {
        return $this->user_id !== null;
    }
}
