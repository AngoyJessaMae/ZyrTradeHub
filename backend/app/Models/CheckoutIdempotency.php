<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
class CheckoutIdempotency extends Model { use HasFactory; protected $fillable=['customer_id','order_id','idempotency_key','request_hash','status','response_payload','expires_at']; protected function casts(): array{return ['response_payload'=>'array','expires_at'=>'datetime'];} public function customer(){return $this->belongsTo(CustomerProfile::class,'customer_id');} public function order(){return $this->belongsTo(Order::class);} }
