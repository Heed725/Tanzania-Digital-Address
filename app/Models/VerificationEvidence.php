<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VerificationEvidence extends Model
{
    protected $table = 'verification_evidence';
    protected $fillable = ['verification_request_id', 'uploaded_by', 'original_name', 'stored_path', 'mime_type', 'file_size'];
    protected $hidden = ['stored_path'];

    public function request(): BelongsTo { return $this->belongsTo(AddressVerificationRequest::class, 'verification_request_id'); }
    public function uploader(): BelongsTo { return $this->belongsTo(User::class, 'uploaded_by'); }
}
