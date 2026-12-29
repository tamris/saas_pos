<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('addon_category')) {
            Schema::create('addon_category', function (Blueprint $table) {
                $table->id();
                $table->foreignId('addon_id')->constrained('addons')->cascadeOnDelete();
                $table->foreignId('category_id')->constrained('categories')->cascadeOnDelete();
                $table->timestamps();

                $table->unique(['addon_id', 'category_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('addon_category');
    }
};
