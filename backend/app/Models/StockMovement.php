<?php
namespace App\Models;
use App\Enums\StockMovementType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
class StockMovement extends Model { use HasFactory; protected $fillable=['inventory_id','created_by','type','quantity_delta','quantity_before','quantity_after','reference_type','reference_id','notes']; protected function casts(): array{return ['type'=>StockMovementType::class,'quantity_delta'=>'integer','quantity_before'=>'integer','quantity_after'=>'integer'];} public function inventory(){return $this->belongsTo(Inventory::class);} public function creator(){return $this->belongsTo(User::class,'created_by');} }
