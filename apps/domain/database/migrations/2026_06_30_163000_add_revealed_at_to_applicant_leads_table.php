<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('applicant_leads', function (Blueprint $table): void {
            $table->timestamp('revealed_at')->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('applicant_leads', function (Blueprint $table): void {
            $table->dropColumn('revealed_at');
        });
    }
};
