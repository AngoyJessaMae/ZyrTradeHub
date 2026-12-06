<?php
namespace Database\Factories;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
class InventoryFactory extends Factory { public function definition(): array { return ['product_id'=>Product::factory(),'quantity'=>fake()->numberBetween(0,100),'reserved_quantity'=>0,'low_stock_threshold'=>5]; } }
