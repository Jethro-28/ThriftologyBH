<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'Test User',
                'fullname' => 'Test User',
                'address' => 'Manama, Bahrain',
                'contact_no' => '+973 3000 0000',
                'role' => 'customer',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );

        User::updateOrCreate(
            ['email' => 'admin@thriftologybh.com'],
            [
                'name' => 'Admin User',
                'fullname' => 'Admin User',
                'address' => 'Manama, Bahrain',
                'contact_no' => '+973 3000 0001',
                'role' => 'admin',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );

        User::updateOrCreate(
            ['email' => 'finance@thriftologybh.com'],
            [
                'name' => 'Finance Officer',
                'fullname' => 'Finance Officer',
                'address' => 'Riffa, Bahrain',
                'contact_no' => '+973 3000 0002',
                'role' => 'finance',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );

        User::updateOrCreate(
            ['email' => 'logistics@thriftologybh.com'],
            [
                'name' => 'Logistics Officer',
                'fullname' => 'Logistics Officer',
                'address' => 'Muharraq, Bahrain',
                'contact_no' => '+973 3000 0003',
                'role' => 'logistics',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );

        $this->call(ProductSeeder::class);
    }
}
