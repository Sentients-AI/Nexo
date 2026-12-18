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
        Schema::table('variants', function (Blueprint $t): void {
            $t->unique(['id', 'vendor_id']);
        });
        Schema::create('stock_levels', function (Blueprint $t): void {
            $t->unsignedBigInteger('variant_id')->primary();
            $t->unsignedBigInteger('vendor_id')->index();
            $t->foreign(['variant_id', 'vendor_id'])->references(['id', 'vendor_id'])->on('variants')->restrictOnUpdate()->restrictOnDelete();
            $t->unsignedInteger('on_hand')->default(0);
            $t->unsignedInteger('reserved')->default(0);
            $t->unsignedInteger('version')->default(0);
        });
        DB::statement('ALTER TABLE stock_levels ADD CONSTRAINT stock_available_check CHECK (reserved <= on_hand)');
        Schema::create('carts', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->restrictOnDelete()->restrictOnUpdate();
            $t->char('session_token_hash', 64)->nullable()->unique();
            $t->string('status', 16)->default('active');
            $t->unsignedTinyInteger('active_marker')->nullable()->storedAs("IF(status='active',1,NULL)");
            $t->unique(['user_id', 'active_marker']);
        });
        DB::statement("ALTER TABLE carts ADD CONSTRAINT cart_owner_check CHECK ((user_id IS NULL) <> (session_token_hash IS NULL)), ADD CONSTRAINT cart_state_check CHECK (status IN ('active','merged','converted','abandoned'))");
        Schema::create('cart_lines', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('cart_id')->constrained()->cascadeOnDelete()->restrictOnUpdate();
            $t->foreignId('variant_id')->constrained()->restrictOnDelete()->restrictOnUpdate();
            $t->unsignedTinyInteger('qty');
            $t->bigInteger('price_minor');
            $t->unique(['cart_id', 'variant_id']);
        });
        DB::statement('ALTER TABLE cart_lines ADD CONSTRAINT cart_qty_check CHECK (qty BETWEEN 1 AND 20), ADD CONSTRAINT cart_price_check CHECK (price_minor > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('cart_lines');
        Schema::dropIfExists('carts');
        Schema::dropIfExists('stock_levels');
        Schema::table('variants', function (Blueprint $t): void {
            $t->dropUnique(['id', 'vendor_id']);
        });
    }
};
