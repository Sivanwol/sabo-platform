<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Which revision number a restore revision was copied from.
     */
    public function up(): void
    {
        Schema::table('content_page_revisions', function (Blueprint $table) {
            $table->unsignedInteger('restored_from_number')->nullable()->after('note');
        });
    }

    /**
     * Drop restored_from_number.
     */
    public function down(): void
    {
        Schema::table('content_page_revisions', function (Blueprint $table) {
            $table->dropColumn('restored_from_number');
        });
    }
};
