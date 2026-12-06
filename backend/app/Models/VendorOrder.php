<?php
namespace App\Models;
use App\Enums\{OrderStatus,PaymentStatus,FulfillmentStatus};
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
class VendorOrder extends Model { use HasFactory; protected $fillable=['order_id','vendor_id','vendor_order_number','status','payment_status','fulfillment_status','subtotal','shipping_total','tax_total','grand_total','fulfillment_snapshot']; protected function casts(): array{return ['status'=>OrderStatus::class,'payment_status'=>PaymentStatus::class,'fulfillment_status'=>FulfillmentStatus::class,'subtotal'=>'decimal:2','shipping_total'=>'decimal:2','tax_total'=>'decimal:2','grand_total'=>'decimal:2','fulfillment_snapshot'=>'array'];} public function order(){return $this->belongsTo(Order::class);} public function vendor(){return $this->belongsTo(VendorProfile::class,'vendor_id');} public function items(){return $this->hasMany(OrderItem::class);} public function payment(){return $this->hasOne(Payment::class);} public function statusHistories(){return $this->hasMany(OrderStatusHistory::class);} }
