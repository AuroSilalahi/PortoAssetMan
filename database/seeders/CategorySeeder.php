<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('r_asset_catg')->insert([
            ['name' => 'Kost', 'description' => 'Tempat Kost'],
            ['name'=> 'Kantor', 'description'=> 'Tempat Kantor'],
            ['name'=> 'Rumah', 'description'=> 'Rumah Kosong'],
            ['name'=> 'Tanah', 'description'=> 'Tanah Kosong'],

        ]);

    }
}
