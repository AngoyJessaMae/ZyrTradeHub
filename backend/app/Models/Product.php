<?php
namespace App\Models;
use App\Enums\ProductStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Model;
class Product extends Model { use HasFactory, SoftDeletes; protected $fillable=['vendor_id','category_id','unit_id','sku','name','slug','description','price','minimum_order_quantity','compare_at_price','status','is_featured']; protected function casts(): array{return ['price'=>'decimal:2','minimum_order_quantity'=>'integer','compare_at_price'=>'decimal:2','status'=>ProductStatus::class,'is_featured'=>'boolean'];} public function vendor(){return $this->belongsTo(VendorProfile::class,'vendor_id');} public function category(){return $this->belongsTo(Category::class);} public function unit(){return $this->belongsTo(Unit::class);} public function images(){return $this->hasMany(ProductImage::class);} public function inventory(){return $this->hasOne(Inventory::class);} public function orderItems(){return $this->hasMany(OrderItem::class);} public function reviews(){return $this->hasMany(Review::class);} }
