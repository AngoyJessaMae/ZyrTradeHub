<?php
namespace App\Models;
use App\Enums\VendorStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Model;
class VendorProfile extends Model { use HasFactory, SoftDeletes; protected $fillable = ['user_id','business_name','slug','status','tax_identifier','description','application_review_reason','approved_at','suspended_at','suspension_reason']; protected function casts(): array { return ['status'=>VendorStatus::class,'approved_at'=>'datetime','suspended_at'=>'datetime']; } public function user(){return $this->belongsTo(User::class);} public function products(){return $this->hasMany(Product::class,'vendor_id');} public function paymentMethods(){return $this->hasMany(VendorPaymentMethod::class,'vendor_id');} public function fulfillmentSettings(){return $this->hasOne(VendorFulfillmentSetting::class,'vendor_id');} public function vendorOrders(){return $this->hasMany(VendorOrder::class,'vendor_id');} }
