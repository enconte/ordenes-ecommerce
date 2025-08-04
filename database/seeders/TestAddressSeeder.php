<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Address;

class TestAddressSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $address = Address::create([
            'user_id'     => 1,
            'line1'      => '123 Fake Street',
            'city'        => 'Test',
            'state'        => 'Test',
            'country'        => 'Test',
            'zip' => '12345',
        ]);
    }
}
