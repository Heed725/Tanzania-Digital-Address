<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class AddressCorrectionRequest extends Model
{
    public const TYPES=['location','region','district','ward','neighbourhood','road','postcode','label','building_information','other'];
    protected $fillable=['address_id','user_id','correction_type','current_value','requested_value','requested_latitude','requested_longitude','distance_meters','reason','status','reviewed_by','review_note','reviewed_at','replacement_address_id'];
    protected $casts=['requested_latitude'=>'float','requested_longitude'=>'float','reviewed_at'=>'datetime'];
    public function address(): BelongsTo{return $this->belongsTo(Address::class);} public function requester(): BelongsTo{return $this->belongsTo(User::class,'user_id');} public function reviewer(): BelongsTo{return $this->belongsTo(User::class,'reviewed_by');} public function replacement(): BelongsTo{return $this->belongsTo(Address::class,'replacement_address_id');}
}
