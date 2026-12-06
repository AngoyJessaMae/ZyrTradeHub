<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
class Unit extends Model { use HasFactory, \Illuminate\Database\Eloquent\SoftDeletes; protected $fillable=['name','abbreviation','is_active']; protected function casts(): array{return ['is_active'=>'boolean'];} public function products(){return $this->hasMany(Product::class);} }
