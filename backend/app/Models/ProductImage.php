<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
class ProductImage extends Model { use HasFactory; protected $fillable=['product_id','path','alt_text','sort_order','is_primary']; protected function casts(): array{return ['sort_order'=>'integer','is_primary'=>'boolean'];} public function product(){return $this->belongsTo(Product::class);} }
