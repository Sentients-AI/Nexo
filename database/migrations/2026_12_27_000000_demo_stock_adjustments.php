<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('demo_stock_adjustments', function (Blueprint $t): void {
            $t->id();
            $t->unsignedBigInteger('vendor_id');
            $t->unsignedBigInteger('variant_id');
            $t->foreign(['variant_id', 'vendor_id'], 'adjustment_variant_store')->references(['id', 'vendor_id'])->on('variants');
            $t->foreign('variant_id')->references('variant_id')->on('stock_levels');
            $t->foreignId('actor_id')->constrained('users');
            $t->uuid('request_id');
            $t->unique(['vendor_id', 'request_id']);
            $t->string('kind', 16);
            $t->string('reason', 250);
            $t->bigInteger('delta');
            $t->unsignedInteger('previous');
            $t->unsignedInteger('result');
            $t->unsignedInteger('version');
            $t->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('demo_stock_adjustments');
    }
};
