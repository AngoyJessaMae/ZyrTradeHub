<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
class Refund extends Model { use HasFactory; protected $fillable=['payment_id','resolved_by','idempotency_key','amount','status','reason','provider_reference','resolved_at']; protected function casts(): array{return ['status'=>\App\Enums\RefundStatus::class,'amount'=>'decimal:2','resolved_at'=>'datetime'];} public function payment(){return $this->belongsTo(Payment::class);} public function resolver(){return $this->belongsTo(User::class,'resolved_by');} }
