<?php
namespace App\Models;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
class Payment extends Model { use HasFactory; protected $fillable=['vendor_order_id','vendor_payment_method_id','method_type','provider','status','amount','refunded_amount','transaction_reference','payment_account_snapshot','verified_at','collected_at','collected_by','collection_notes','refunded_at','failure_reason']; protected function casts(): array{return ['status'=>PaymentStatus::class,'amount'=>'decimal:2','refunded_amount'=>'decimal:2','payment_account_snapshot'=>'array','verified_at'=>'datetime','collected_at'=>'datetime','refunded_at'=>'datetime'];} public function vendorOrder(){return $this->belongsTo(VendorOrder::class);} public function vendorPaymentMethod(){return $this->belongsTo(VendorPaymentMethod::class);} public function collector(){return $this->belongsTo(User::class,'collected_by');} public function submissions(){return $this->hasMany(PaymentSubmission::class);} public function refunds(){return $this->hasMany(Refund::class);} }
