<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('demo_fulfilment_events', function (Blueprint $t) {
            $t->id();
            $t->uuid('order_id');
            $t->unsignedBigInteger('vendor_id');
            $t->foreign(['order_id', 'vendor_id'])->references(['order_id', 'vendor_id'])->on('demo_vendor_orders');
            $t->foreignId('user_id')->constrained();
            $t->string('previous', 32);
            $t->string('status', 32);
            $t->string('carrier', 80)->nullable();
            $t->string('tracking', 100)->nullable();
            $t->string('reason', 500)->nullable();
            $t->timestamp('created_at')->useCurrent();
            $t->unique(['order_id', 'vendor_id', 'status'], 'demo_transition_once');
        });
        Schema::create('demo_refunds', function (Blueprint $t) {
            $t->uuid('order_id');
            $t->unsignedBigInteger('vendor_id');
            $t->primary(['order_id', 'vendor_id']);
            $t->foreign(['order_id', 'vendor_id'])->references(['order_id', 'vendor_id'])->on('demo_vendor_orders');
            $t->unsignedBigInteger('amount');
            $t->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('demo_refunds');
        Schema::dropIfExists('demo_fulfilment_events');
    }
};
