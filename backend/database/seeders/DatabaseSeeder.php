<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $roles = collect([
            ['name' => 'Administrator', 'slug' => 'administrator'],
            ['name' => 'Vendor', 'slug' => 'vendor'],
            ['name' => 'Customer', 'slug' => 'customer'],
        ])->mapWithKeys(fn (array $role) => [
            $role['slug'] => Role::firstOrCreate(['slug' => $role['slug']], $role),
        ]);

        User::firstOrCreate(
            ['email' => 'admin@zyrtradehub.test'],
            [
                'name' => 'ZyrTradeHub Administrator',
                'role_id' => $roles['administrator']->id,
                'password' => Hash::make('Admin123!Zyr'),
                'status' => 'active',
            ],
        );
    }
}
