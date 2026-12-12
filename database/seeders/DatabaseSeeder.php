<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Demo data for a factory that makes shelving and workshop furniture.
     */
    public function run(): void
    {
        // Deliver demo alerts straight to the app, without a queue worker or emails.
        config(['queue.default' => 'sync', 'mail.default' => 'array']);

        User::factory()->manager()->create(['name' => 'Mona Reed', 'email' => 'manager@example.com']);
        User::factory()->create(['name' => 'Omar Lane', 'email' => 'operator@example.com']);

        $this->call([
            ProductSeeder::class,
            CustomerSeeder::class,
            OrderSeeder::class,
        ]);
    }
}
