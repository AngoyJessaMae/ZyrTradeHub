<?php
namespace App\Models;
use App\Enums\AddressType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
class Address extends Model { use HasFactory; protected $fillable = ['user_id','label','type','recipient_name','phone','line1','line2','city','province','postal_code','country_code','is_default']; protected function casts(): array { return ['type'=>AddressType::class,'is_default'=>'boolean']; } public function user(){return $this->belongsTo(User::class);} }
