<?php
namespace App\Models;use Illuminate\Database\Eloquent\Model;use Illuminate\Database\Eloquent\Relations\BelongsTo;
class SecurityEvent extends Model{public $timestamps=false;protected $fillable=['user_id','event_type','risk_level','ip_address','metadata','created_at'];protected $casts=['metadata'=>'array','created_at'=>'datetime'];public function user():BelongsTo{return $this->belongsTo(User::class);}}
