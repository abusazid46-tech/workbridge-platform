<?php

namespace Database\Seeders;

use App\Models\ServiceCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ServiceCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Electrician', 'icon' => 'bolt', 'half' => 550, 'full' => 1000, 'desc' => 'Wiring, breaker panels, inverter setup, and residential electrical diagnostics.'],
            ['name' => 'Plumber', 'icon' => 'wrench', 'half' => 500, 'full' => 950, 'desc' => 'Pipe fitting, leak repairs, bathroom fixtures, and water tank maintenance.'],
            ['name' => 'Carpenter', 'icon' => 'hammer', 'half' => 600, 'full' => 1100, 'desc' => 'Modular furniture assembly, door/window repair, and custom woodwork.'],
            ['name' => 'AC Technician', 'icon' => 'snowflake', 'half' => 650, 'full' => 1200, 'desc' => 'Split & window AC servicing, gas refilling, installation, and PCB repairs.'],
            ['name' => 'Painter', 'icon' => 'paint-brush', 'half' => 550, 'full' => 1000, 'desc' => 'Interior, exterior, waterproofing, and smooth wall texture painting.'],
            ['name' => 'Mechanic', 'icon' => 'cog', 'half' => 600, 'full' => 1150, 'desc' => 'Two-wheeler, car diagnostics, battery replacement, and mechanical repairs.'],
            ['name' => 'Cleaning Staff', 'icon' => 'sparkles', 'half' => 450, 'full' => 850, 'desc' => 'Deep home cleaning, kitchen sanitization, and commercial housekeeping.'],
            ['name' => 'Construction Worker', 'icon' => 'building', 'half' => 500, 'full' => 950, 'desc' => 'Masonry, tiling, plastering, and general civil renovation work.'],
            ['name' => 'Appliance Repair', 'icon' => 'cpu-chip', 'half' => 550, 'full' => 1050, 'desc' => 'Washing machine, refrigerator, microwave, and home appliance servicing.'],
            ['name' => 'General Labour', 'icon' => 'users', 'half' => 400, 'full' => 750, 'desc' => 'Loading, shifting, warehouse helpers, and facility support staff.'],
            ['name' => 'Delivery Worker', 'icon' => 'truck', 'half' => 450, 'full' => 850, 'desc' => 'Dedicated local parcel delivery, warehouse dispatch, and fleet logistics.'],
            ['name' => 'Other Skilled Services', 'icon' => 'briefcase', 'half' => 550, 'full' => 1000, 'desc' => 'Welding, fabrication, gardening, and specialized technical trades.'],
        ];

        foreach ($categories as $index => $cat) {
            $slug = Str::slug($cat['name']);
            ServiceCategory::updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $cat['name'],
                    'icon' => $cat['icon'],
                    'image_path' => config('images.categories.' . $slug, config('images.fallback_category')),
                    'description' => $cat['desc'],
                    'base_half_day_rate' => $cat['half'],
                    'base_full_day_rate' => $cat['full'],
                    'service_charge_percent' => 5.00,
                    'booking_fee_amount' => 25.00,
                    'is_active' => true,
                    'sort_order' => $index + 1,
                ]
            );
        }
    }
}
