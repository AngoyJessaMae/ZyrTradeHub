<?php
namespace App\Models;
use App\Enums\FulfillmentStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
class OrderItem extends Model { use HasFactory; protected $fillable=['vendor_order_id','product_id','product_name_snapshot','sku_snapshot','unit_price','quantity','line_total','fulfillment_status','product_snapshot']; protected function casts(): array{return ['unit_price'=>'decimal:2','quantity'=>'integer','line_total'=>'decimal:2','fulfillment_status'=>FulfillmentStatus::class,'product_snapshot'=>'array'];} public function vendorOrder(){return $this->belongsTo(VendorOrder::class);} public function product(){return $this->belongsTo(Product::class);} public function review(){return $this->hasOne(Review::class);} }
