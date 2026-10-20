<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('ad_pricing_rules', function (Blueprint $table) {
            $table->foreignId('cargo_type_id')
                ->nullable()
                ->after('ad_type_id')
                ->constrained()
                ->nullOnDelete();

            $table->index(['component', 'cargo_type_id', 'is_active']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ad_pricing_rules', function (Blueprint $table) {
            $table->dropIndex(['component', 'cargo_type_id', 'is_active']);
            $table->dropConstrainedForeignId('cargo_type_id');
        });
    }
};
