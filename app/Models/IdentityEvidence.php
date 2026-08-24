<?php
namespace App\Models;use Illuminate\Database\Eloquent\Model;use Illuminate\Database\Eloquent\Relations\BelongsTo;
class IdentityEvidence extends Model{protected $table='identity_evidence';protected $fillable=['identity_profile_id','uploaded_by','original_name','stored_path','mime_type','file_size'];protected $hidden=['stored_path'];public function profile():BelongsTo{return $this->belongsTo(IdentityProfile::class,'identity_profile_id');}}
