<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Model;
class Review extends Model { use HasFactory, SoftDeletes; protected $fillable=['order_item_id','product_id','customer_id','rating','title','body','verified_at']; protected function casts(): array{return ['rating'=>'integer','verified_at'=>'datetime'];} public function orderItem(){return $this->belongsTo(OrderItem::class);} public function product(){return $this->belongsTo(Product::class);} public function customer(){return $this->belongsTo(CustomerProfile::class,'customer_id');} }
