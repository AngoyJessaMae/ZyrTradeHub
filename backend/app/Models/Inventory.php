<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
class Inventory extends Model { use HasFactory; protected $fillable=['product_id','quantity','reserved_quantity','low_stock_threshold','last_counted_at']; protected function casts(): array{return ['quantity'=>'integer','reserved_quantity'=>'integer','low_stock_threshold'=>'integer','last_counted_at'=>'datetime'];} public function product(){return $this->belongsTo(Product::class);} public function movements(){return $this->hasMany(StockMovement::class);} }
