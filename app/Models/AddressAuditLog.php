<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AddressAuditLog extends Model
{
    public $timestamps = false;
    protected $fillable = ['address_id', 'user_id', 'action', 'metadata', 'created_at'];
    protected $casts = ['metadata' => 'array', 'created_at' => 'datetime'];
    public function address(): BelongsTo { return $this->belongsTo(Address::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
