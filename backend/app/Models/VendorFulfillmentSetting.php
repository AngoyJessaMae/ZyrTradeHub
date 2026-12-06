<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
class VendorFulfillmentSetting extends Model { use HasFactory; protected $fillable=['vendor_id','carrier_name','flat_shipping_fee','processing_days','estimated_delivery_days','supported_regions','fulfillment_methods','pickup_instructions','is_active']; protected function casts(): array{return ['flat_shipping_fee'=>'decimal:2','processing_days'=>'integer','estimated_delivery_days'=>'integer','supported_regions'=>'array','fulfillment_methods'=>'array','is_active'=>'boolean'];} public function vendor(){return $this->belongsTo(VendorProfile::class,'vendor_id');} }
