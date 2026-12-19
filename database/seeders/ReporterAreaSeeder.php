<?php

namespace Database\Seeders;

use App\Models\ReporterArea;
use Illuminate\Database\Seeder;

class ReporterAreaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run()
    {
        $areas = [
            "বিভাগ",
            "জেলা",
            "উপজেলা",
            "পৌরসভা",
            "ইউনিয়ন",
        ];

        foreach ($areas as $area) {
            ReporterArea::create(['name' => $area]);
        }
    }
}
