<?php
namespace Database\Factories;
use App\Models\{Category,Unit,VendorProfile};
use Illuminate\Database\Eloquent\Factories\Factory;
class ProductFactory extends Factory { public function definition(): array { $name=fake()->unique()->productName(); return ['vendor_id'=>VendorProfile::factory(),'category_id'=>Category::factory(),'unit_id'=>Unit::factory(),'sku'=>fake()->unique()->bothify('SKU-####??'),'name'=>$name,'slug'=>fake()->unique()->slug(),'description'=>fake()->sentence(),'price'=>fake()->randomFloat(2,10,1000),'status'=>'active','is_featured'=>false]; } }
