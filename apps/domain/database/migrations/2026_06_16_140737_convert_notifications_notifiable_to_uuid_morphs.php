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
        if ($this->notifiableIdColumnType() === 'uuid') {
            return;
        }

        Schema::table('notifications', function (Blueprint $table) {
            $table->dropMorphs('notifiable');
        });

        Schema::table('notifications', function (Blueprint $table) {
            $table->uuidMorphs('notifiable');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if ($this->notifiableIdColumnType() !== 'uuid') {
            return;
        }

        Schema::table('notifications', function (Blueprint $table) {
            $table->dropMorphs('notifiable');
        });

        Schema::table('notifications', function (Blueprint $table) {
            $table->morphs('notifiable');
        });
    }

    private function notifiableIdColumnType(): ?string
    {
        if (! Schema::hasTable('notifications') || ! Schema::hasColumn('notifications', 'notifiable_id')) {
            return null;
        }

        if (DB::connection()->getDriverName() !== 'pgsql') {
            return Schema::getColumnType('notifications', 'notifiable_id');
        }

        return DB::table('information_schema.columns')
            ->where('table_schema', 'public')
            ->where('table_name', 'notifications')
            ->where('column_name', 'notifiable_id')
            ->value('data_type');
    }
};
