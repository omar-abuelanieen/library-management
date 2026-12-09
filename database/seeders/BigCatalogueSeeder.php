<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\Category;
class BigCatalogueSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
public function run(): void
{
    $now = now();

    foreach (range(1, 100) as $chunk) {          // 100 دفعة × 1000 = 100 ألف
        $titles = [];
        for ($i = 0; $i < 1000; $i++) {
            $titles[] = [
                'isbn'        => fake()->unique()->isbn13(),
                'category_id' => Category::inRandomOrder()->value('id'),   // غيّر لو العمود بيقبل null
                'created_at'  => $now,
                'updated_at'  => $now,
            ];
        }
        DB::table('titles')->insert($titles);
    }

    DB::table('titles')->orderBy('id')->select('id')->chunk(1000, function ($rows) {
        $translations = [];
        foreach ($rows as $row) {
            $translations[] = ['title_id' => $row->id, 'locale' => 'en', 'name' => fake()->sentence(3)];
            if ($row->id % 2 === 0) {
                $translations[] = ['title_id' => $row->id, 'locale' => 'ar', 'name' => 'كتاب '.fake()->numerify('####')];
            }
        }
        DB::table('title_translations')->insert($translations);
    });
}
    }

