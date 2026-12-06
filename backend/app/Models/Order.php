<?php
namespace App\Models;
use App\Enums\{OrderStatus,PaymentStatus,FulfillmentStatus};
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Model;
class Order extends Model { use HasFactory, SoftDeletes; protected $fillable=['customer_id','order_number','currency','status','payment_status','fulfillment_status','subtotal','shipping_total','tax_total','discount_total','grand_total','placed_at','cancelled_at','customer_note']; protected function casts(): array{return ['status'=>OrderStatus::class,'payment_status'=>PaymentStatus::class,'fulfillment_status'=>FulfillmentStatus::class,'subtotal'=>'decimal:2','shipping_total'=>'decimal:2','tax_total'=>'decimal:2','discount_total'=>'decimal:2','grand_total'=>'decimal:2','placed_at'=>'datetime','cancelled_at'=>'datetime'];} public function customer(){return $this->belongsTo(CustomerProfile::class,'customer_id');} public function vendorOrders(){return $this->hasMany(VendorOrder::class);} public function addresses(){return $this->hasMany(OrderAddress::class);} public function checkoutIdempotency(){return $this->hasOne(CheckoutIdempotency::class);} public function statusHistories(){return $this->hasMany(OrderStatusHistory::class);} }
