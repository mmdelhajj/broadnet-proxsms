<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class LanguageSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('languages')->updateOrInsert(
            ['code' => 'en'],
            [
                'name' => 'English',
                'flag' => '🇺🇸',
                'is_default' => true,
                'is_active' => true,
                'rtl' => false,
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );
    }
}
