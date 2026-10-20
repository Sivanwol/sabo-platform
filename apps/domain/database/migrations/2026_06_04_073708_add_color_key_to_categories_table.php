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
        Schema::table('categories', function (Blueprint $table) {
            $table->string('color_key', 25)
                ->default('slate')
                ->after('icon_key');
        });

        DB::table('categories')
            ->where('slug', 'restaurants')
            ->update(['color_key' => 'emerald']);

        DB::table('categories')
            ->where('slug', 'fast-food')
            ->update(['color_key' => 'amber']);

        DB::table('categories')
            ->where('slug', 'electronics')
            ->update(['color_key' => 'blue']);

        DB::table('categories')
            ->where('slug', 'other')
            ->update(['color_key' => 'slate']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn('color_key');
        });
    }
};
