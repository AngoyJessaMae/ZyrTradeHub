<?php
namespace Database\Factories;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
class VendorProfileFactory extends Factory { public function definition(): array { return ['user_id'=>User::factory(),'business_name'=>fake()->company(),'slug'=>fake()->unique()->slug(),'status'=>'pending','description'=>fake()->sentence()]; } }
