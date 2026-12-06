<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
class AuditLog extends Model { use HasFactory; public $timestamps=false; protected $fillable=['user_id','auditable_type','auditable_id','action','result','metadata','old_values','new_values','ip_address','user_agent','created_at']; protected function casts(): array{return ['metadata'=>'array','old_values'=>'array','new_values'=>'array','created_at'=>'datetime'];} public function user(){return $this->belongsTo(User::class);} public function auditable(){return $this->morphTo();} }
