<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Test accounts (documented in README.md) + extra agents/customers for realistic data.
 * Password for every account: password
 */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            // The three main test accounts, one per role.
            ['name' => 'Admin User', 'email' => 'admin@rentify.test', 'role' => 'admin', 'phone' => '0500000001'],
            ['name' => 'Agent User', 'email' => 'agent@rentify.test', 'role' => 'agent', 'phone' => '0500000002'],
            ['name' => 'Customer User', 'email' => 'customer@rentify.test', 'role' => 'customer', 'phone' => '0500000003'],

            // Second agent
            ['name' => 'Faisal Al-Harbi', 'email' => 'faisal.agent@rentify.test', 'role' => 'agent', 'phone' => '0551234501'],

            // More customers (example.com is a reserved domain - no real mailboxes)
            ['name' => 'Abdullah Al-Qahtani', 'email' => 'abdullah@example.com', 'role' => 'customer', 'phone' => '0551234510'],
            ['name' => 'Noura Al-Otaibi', 'email' => 'noura@example.com', 'role' => 'customer', 'phone' => '0551234511'],
            ['name' => 'Khalid Al-Ghamdi', 'email' => 'khalid@example.com', 'role' => 'customer', 'phone' => '0551234512'],
            ['name' => 'Sara Al-Zahrani', 'email' => 'sara@example.com', 'role' => 'customer', 'phone' => '0551234513'],
            ['name' => 'Mohammed Al-Juhani', 'email' => 'mohammed@example.com', 'role' => 'customer', 'phone' => '0551234514'],
            ['name' => 'Reem Al-Shehri', 'email' => 'reem@example.com', 'role' => 'customer', 'phone' => '0551234515'],
            ['name' => 'Omar Al-Mutairi', 'email' => 'omar@example.com', 'role' => 'customer', 'phone' => '0551234516'],
            ['name' => 'Lama Al-Dosari', 'email' => 'lama@example.com', 'role' => 'customer', 'phone' => '0551234517'],
            ['name' => 'Yousef Al-Subaie', 'email' => 'yousef@example.com', 'role' => 'customer', 'phone' => '0551234518'],
            ['name' => 'Hind Al-Malki', 'email' => 'hind@example.com', 'role' => 'customer', 'phone' => '0551234519'],
        ];

        foreach ($accounts as $account) {
            // forceCreate because 'role' is intentionally not in $fillable.
            // The 'hashed' cast on User hashes the password automatically.
            User::forceCreate($account + [
                'password' => 'password',
                'email_verified_at' => now(),
            ]);
        }
    }
}
