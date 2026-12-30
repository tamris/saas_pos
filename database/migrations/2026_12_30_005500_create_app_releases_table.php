<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('app_releases', function (Blueprint $table) {
            $table->id();
            $table->string('version', 32);
            $table->unsignedInteger('build_number')->default(1);
            $table->string('platform', 20)->default('android');
            $table->string('download_url')->nullable();
            $table->string('file_path')->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->text('release_notes')->nullable();
            $table->boolean('is_mandatory')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('download_count')->default(0);
            $table->timestamps();

            $table->index(['platform', 'is_active', 'build_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_releases');
    }
};
