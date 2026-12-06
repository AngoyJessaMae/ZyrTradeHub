<?php
namespace App\Models;
use App\Enums\AddressType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
class OrderAddress extends Model { use HasFactory; protected $fillable=['order_id','type','recipient_name','phone','line1','line2','city','province','postal_code','country_code']; protected function casts(): array{return ['type'=>AddressType::class];} public function order(){return $this->belongsTo(Order::class);} }
