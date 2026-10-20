<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stored_files', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('path')->unique();
            $table->string('original_name');
            $table->string('mime');
            $table->unsignedBigInteger('size');
            $table->string('visibility');
            $table->json('audiences')->nullable();
            $table->string('owner_id')->nullable();
            $table->timestamp('public_url_expires_at')->nullable();
            $table->timestamps();

            $table->index('visibility');
            $table->index('public_url_expires_at');
            $table->index('owner_id');
        });

        Schema::create('stored_file_user', function (Blueprint $table): void {
            $table->string('stored_file_id');
            $table->string('user_id');
            $table->primary(['stored_file_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stored_file_user');
        Schema::dropIfExists('stored_files');
    }
};
