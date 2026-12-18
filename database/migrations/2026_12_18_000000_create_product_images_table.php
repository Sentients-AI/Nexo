<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_images', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('vendor_id');
            $table->foreign(['product_id', 'vendor_id'])->references(['id', 'vendor_id'])->on('products')->cascadeOnDelete()->restrictOnUpdate();
            $table->string('path', 64)->unique();
            $table->unsignedTinyInteger('position');
            $table->unsignedSmallInteger('width');
            $table->unsignedSmallInteger('height');
            $table->unique(['product_id', 'position']);
        });
        DB::statement('ALTER TABLE product_images ADD CONSTRAINT product_images_position_check CHECK (position BETWEEN 1 AND 6), ADD CONSTRAINT product_images_size_check CHECK (width BETWEEN 1 AND 1600 AND height BETWEEN 1 AND 1600)');
    }

    public function down(): void
    {
        Schema::dropIfExists('product_images');
    }
};
