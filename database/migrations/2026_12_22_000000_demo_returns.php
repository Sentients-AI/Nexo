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
        Schema::create('demo_returns', function (Blueprint $t) {
            $t->id();
            $t->uuid('order_id');
            $t->unsignedBigInteger('vendor_id');
            $t->foreign(['order_id', 'vendor_id'])->references(['order_id', 'vendor_id'])->on('demo_deliveries');
            $t->unsignedInteger('line_no');
            $t->unsignedTinyInteger('qty');
            $t->string('reason', 500);
            $t->string('status', 16);
            $t->foreignId('decided_by')->nullable()->constrained('users');
            $t->string('rejection', 500)->nullable();
            $t->foreignId('received_by')->nullable()->constrained('users');
            $t->unsignedTinyInteger('received')->default(0);
            $t->unsignedTinyInteger('resellable')->default(0);
            $t->unsignedBigInteger('amount')->default(0);
            $t->timestamps();
        });
        DB::statement("ALTER TABLE demo_returns ADD CONSTRAINT demo_return_qty CHECK (qty BETWEEN 1 AND 20 AND resellable <= received AND received <= qty AND ((status='closed' AND received>0 AND received_by IS NOT NULL) OR (status IN ('requested','approved','rejected') AND received=0 AND amount=0 AND received_by IS NULL)))");
    }

    public function down(): void
    {
        Schema::dropIfExists('demo_returns');
    }
};
