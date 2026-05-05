<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Role;
use App\Models\Product;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Create Roles
        $adminRole = Role::create(['name' => 'admin']);
        $cashierRole = Role::create(['name' => 'cashier']);

        // Create Admin User
        User::factory()->create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => Hash::make('password'),
            'role_id' => $adminRole->id,
        ]);

        // Create Cashier User
        User::factory()->create([
            'name' => 'Cashier User',
            'email' => 'cashier@example.com',
            'password' => Hash::make('password'),
            'role_id' => $cashierRole->id,
        ]);

        // Create Sample Products
        Product::create([
            'name' => 'Coffee Latte',
            'sku' => 'PROD001',
            'price' => 3.50,
            'stock' => 100,
            'description' => 'Creamy coffee latte'
        ]);

        Product::create([
            'name' => 'Cappuccino',
            'sku' => 'PROD002',
            'price' => 3.75,
            'stock' => 50,
            'description' => 'Strong cappuccino'
        ]);

        Product::create([
            'name' => 'Espresso',
            'sku' => 'PROD003',
            'price' => 2.50,
            'stock' => 200,
            'description' => 'Pure espresso shot'
        ]);

        Product::create([
            'name' => 'Croissant',
            'sku' => 'PROD004',
            'price' => 2.00,
            'stock' => 30,
            'description' => 'Butter croissant'
        ]);
    }
}
