<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class AddressTransferRequest extends Model
{
    protected $fillable=['address_id','from_user_id','to_user_id','recipient_phone','recipient_email','status','note','admin_note','accepted_at','approved_at','approved_by','rejected_at'];
    protected $casts=['accepted_at'=>'datetime','approved_at'=>'datetime','rejected_at'=>'datetime'];
    public function address(): BelongsTo{return $this->belongsTo(Address::class);} public function sender(): BelongsTo{return $this->belongsTo(User::class,'from_user_id');} public function recipient(): BelongsTo{return $this->belongsTo(User::class,'to_user_id');} public function approver(): BelongsTo{return $this->belongsTo(User::class,'approved_by');}
}
