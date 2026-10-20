<?php

use App\Enums\AdTypeKind;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ad_types', function (Blueprint $table): void {
            $table->string('kind', 40)->default(AdTypeKind::SingleDelivery->value)->after('id');
        });
    }

    public function down(): void
    {
        Schema::table('ad_types', function (Blueprint $table): void {
            $table->dropColumn('kind');
        });
    }
};
