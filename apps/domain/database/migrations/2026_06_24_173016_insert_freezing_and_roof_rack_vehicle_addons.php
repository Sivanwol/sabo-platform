<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        DB::table('vehicle_addons')->upsert([
            [
                'slug' => 'freezing',
                'name' => 'הקפאה',
                'description' => 'יכולת הובלה בהקפאה כאשר המשלוח דורש זאת.',
                'is_active' => true,
                'sort_order' => 3,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'slug' => 'roof_rack',
                'name' => 'גגון',
                'description' => 'גגון להעמסת מטען על גג הרכב.',
                'is_active' => true,
                'sort_order' => 4,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ], ['slug'], ['name', 'description', 'is_active', 'sort_order', 'updated_at']);
    }

    public function down(): void
    {
        DB::table('vehicle_addons')
            ->whereIn('slug', ['freezing', 'roof_rack'])
            ->delete();
    }
};
