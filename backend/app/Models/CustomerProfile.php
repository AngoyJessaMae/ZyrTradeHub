<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Model;
class CustomerProfile extends Model { use HasFactory, SoftDeletes; protected $fillable = ['user_id','customer_number','date_of_birth']; protected function casts(): array { return ['date_of_birth'=>'date']; } public function user(){return $this->belongsTo(User::class);} public function addresses(){return $this->hasMany(Address::class,'user_id','user_id');} public function orders(){return $this->hasMany(Order::class,'customer_id');} public function reviews(){return $this->hasMany(Review::class,'customer_id');} }
