<?php

namespace Database\Seeders;

use App\Models\Customer;
use Illuminate\Database\Seeder;

class CustomerSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['Harbour Logistics', 'purchasing@harbour-logistics.example', '+44 20 7946 0101', 'Southampton'],
            ['Northgate Auto Parts', 'stores@northgate-auto.example', '+44 161 496 0102', 'Manchester'],
            ['Pine & Field Furniture', 'orders@pinefield.example', '+44 113 496 0103', 'Leeds'],
            ['Riverside College', 'estates@riverside-college.example', '+44 117 496 0104', 'Bristol'],
            ['Summit Outdoor Retail', 'buying@summit-outdoor.example', '+44 131 496 0105', 'Edinburgh'],
            ['Kestrel Engineering', 'supply@kestrel-eng.example', '+44 121 496 0106', 'Birmingham'],
            ['Greenway Food Wholesale', 'warehouse@greenway-food.example', '+44 115 496 0107', 'Nottingham'],
            ['City Library Service', 'facilities@city-library.example', '+44 191 496 0108', 'Newcastle'],
        ] as [$name, $email, $phone, $address]) {
            Customer::query()->create(compact('name', 'email', 'phone', 'address'));
        }
    }
}
