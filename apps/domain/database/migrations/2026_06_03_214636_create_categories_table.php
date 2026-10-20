<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('slug')->unique();
            $table->string('icon_key', 50);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
        });

        $now = now();

        DB::table('categories')->insert([
            [
                'id' => 1,
                'name' => 'מסעדות',
                'slug' => 'restaurants',
                'icon_key' => 'utensils',
                'is_active' => true,
                'sort_order' => 10,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'id' => 2,
                'name' => 'מזון מהיר',
                'slug' => 'fast-food',
                'icon_key' => 'sandwich',
                'is_active' => true,
                'sort_order' => 20,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'id' => 3,
                'name' => 'אלקטרוניקה',
                'slug' => 'electronics',
                'icon_key' => 'cpu',
                'is_active' => true,
                'sort_order' => 30,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'id' => 4,
                'name' => 'אחר',
                'slug' => 'other',
                'icon_key' => 'store',
                'is_active' => true,
                'sort_order' => 999,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement("SELECT setval('categories_id_seq', (SELECT MAX(id) FROM categories))");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
