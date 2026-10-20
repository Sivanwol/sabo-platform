<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $other = DB::table('categories')->where('slug', 'other')->first();

        if ($other === null) {
            return;
        }

        DB::transaction(function () use ($other): void {
            DB::table('advertiser_profiles')->where('category_id', $other->id)->update(['category_id' => null]);
            DB::table('published_ads')->where('category_id', $other->id)->update(['category_id' => null]);
            DB::table('categories')->where('id', $other->id)->delete();
        });
    }

    public function down(): void
    {
        if (DB::table('categories')->where('slug', 'other')->exists()) {
            return;
        }

        DB::table('categories')->insert([
            'name' => 'אחר',
            'slug' => 'other',
            'icon_key' => 'store',
            'is_active' => true,
            'sort_order' => 999,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
};
