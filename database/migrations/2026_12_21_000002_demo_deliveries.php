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
        Schema::create('demo_deliveries', function (Blueprint $t) {
            $t->uuid('order_id');
            $t->unsignedBigInteger('vendor_id');
            $t->primary(['order_id', 'vendor_id']);
            $t->foreign(['order_id', 'vendor_id'])->references(['order_id', 'vendor_id'])->on('demo_vendor_orders');
            $t->string('actor', 12);
            $t->foreignId('user_id')->nullable()->constrained();
            $t->dateTime('confirmed_at');
        });
        DB::statement("ALTER TABLE demo_deliveries ADD CONSTRAINT demo_delivery_actor CHECK ((actor = 'system' AND user_id IS NULL) OR (actor IN ('buyer','vendor') AND user_id IS NOT NULL))");
    }

    public function down(): void
    {
        Schema::dropIfExists('demo_deliveries');
    }
};
