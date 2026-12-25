<?php

namespace Database\Seeders;

use App\Models\Skill;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class SkillSeeder extends Seeder
{
    public function run(): void
    {
        $skills = [
            ['Residential Wiring', 'service'],
            ['Three-Phase Maintenance', 'service'],
            ['PVC & Copper Plumbing', 'service'],
            ['Split AC Servicing', 'service'],
            ['Modular Furniture Fitting', 'service'],
            ['Interior Wall Painting', 'service'],
            ['Engine Diagnostics', 'service'],
            ['Deep Sanitization', 'service'],
            ['Masonry & Tiling', 'service'],
            ['Laravel / PHP', 'job'],
            ['Accounting & Tally', 'job'],
            ['Customer Support', 'job'],
            ['Sales & Field Operations', 'job'],
            ['Warehouse Logistics', 'both'],
            ['Site Supervision', 'both'],
        ];

        foreach ($skills as [$name, $type]) {
            Skill::updateOrCreate(
                ['slug' => Str::slug($name)],
                [
                    'name' => $name,
                    'category_type' => $type,
                    'is_active' => true,
                ]
            );
        }
    }
}
