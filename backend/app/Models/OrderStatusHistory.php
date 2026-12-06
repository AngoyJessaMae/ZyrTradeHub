<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
class OrderStatusHistory extends Model { use HasFactory; public $timestamps=false; protected $fillable=['order_id','vendor_order_id','changed_by','status','notes','created_at']; protected function casts(): array{return ['created_at'=>'datetime'];} public function order(){return $this->belongsTo(Order::class);} public function vendorOrder(){return $this->belongsTo(VendorOrder::class);} public function changer(){return $this->belongsTo(User::class,'changed_by');} }
