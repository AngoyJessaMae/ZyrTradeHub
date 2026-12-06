<?php
namespace App\Models;
use App\Enums\PaymentMethodType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
class VendorPaymentMethod extends Model { use HasFactory; protected $fillable=['vendor_id','type','provider','customer_instructions','account_name','account_last4','token_reference','is_default','is_active']; protected function casts(): array{return ['type'=>PaymentMethodType::class,'is_default'=>'boolean','is_active'=>'boolean'];} public function getDisplayProviderAttribute(): string { return str_starts_with(strtolower((string)$this->provider),'fictional')?'Manual e-wallet transfer':$this->provider; } public function vendor(){return $this->belongsTo(VendorProfile::class,'vendor_id');} public function payments(){return $this->hasMany(Payment::class);} }
