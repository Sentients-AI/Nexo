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
        Schema::create('demo_rates', function (Blueprint $t) {
            $t->foreignId('vendor_id')->constrained();
            $t->string('zone', 24);
            $t->unsignedInteger('fee');
            $t->unsignedInteger('threshold')->nullable();
            $t->primary(['vendor_id', 'zone']);
        });
        Schema::create('demo_orders', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignId('user_id')->constrained();
            $t->uuid('checkout_key');
            $t->unique(['user_id', 'checkout_key']);
            $t->string('status', 20);
            $t->text('address');
            $t->unsignedBigInteger('total');
            $t->dateTime('expires_at')->index();
            $t->boolean('extended')->default(false);
            $t->timestamp('created_at')->useCurrent();
        });
        Schema::create('demo_vendor_orders', function (Blueprint $t) {
            $t->foreignUuid('order_id')->references('id')->on('demo_orders');
            $t->foreignId('vendor_id')->constrained();
            $t->primary(['order_id', 'vendor_id']);
            $t->json('snapshot');
            $t->string('status', 32);
        });
        Schema::create('demo_holds', function (Blueprint $t) {
            $t->foreignUuid('order_id')->references('id')->on('demo_orders');
            $t->foreignId('variant_id')->references('variant_id')->on('stock_levels');
            $t->primary(['order_id', 'variant_id']);
            $t->unsignedTinyInteger('qty');
            $t->string('status', 16);
        });
        DB::statement('ALTER TABLE demo_holds ADD CONSTRAINT demo_qty CHECK (qty BETWEEN 1 AND 20)');
        Schema::create('demo_movements', function (Blueprint $t) {
            $t->id();
            $t->uuid('order_id');
            $t->unsignedBigInteger('variant_id');
            $t->string('action', 16);
            $t->integer('reserved_delta');
            $t->integer('on_hand_delta');
            $t->timestamp('created_at')->useCurrent();
            $t->unique(['order_id', 'variant_id', 'action']);
        });
        Schema::create('demo_attempts', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('order_id')->references('id')->on('demo_orders');
            $t->uuid('event_id')->unique();
            $t->string('outcome', 20);
            $t->unsignedBigInteger('amount');
            $t->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        foreach (['demo_attempts', 'demo_movements', 'demo_holds', 'demo_vendor_orders', 'demo_orders', 'demo_rates'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
