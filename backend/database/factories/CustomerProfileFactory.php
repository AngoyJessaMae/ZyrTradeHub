<?php
namespace Database\Factories;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
class CustomerProfileFactory extends Factory { public function definition(): array { return ['user_id'=>User::factory(),'customer_number'=>'CUS-'.fake()->unique()->numerify('#####')]; } }
