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
        Schema::create('variants', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->collation('utf8mb4_0900_bin')->unique();
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('vendor_id');
            $table->string('sku');
            $table->bigInteger('price_minor');
            $table->bigInteger('compare_at_minor')->nullable();
            $table->char('currency', 3)->collation('utf8mb4_0900_bin')->default('MYR');
            $table->unsignedInteger('weight_grams');
            $table->boolean('is_active')->default(false);
            $table->string('option_signature')->collation('utf8mb4_0900_bin')->default('');
            $table->timestamps(6);

            $table->foreign(['product_id', 'vendor_id'])->references(['id', 'vendor_id'])
                ->on('products')->restrictOnDelete()->restrictOnUpdate();
            $table->unique(['vendor_id', 'sku']);
            $table->unique(['product_id', 'option_signature']);
        });

        DB::statement(<<<'SQL'
            ALTER TABLE variants
                ADD CONSTRAINT variants_public_id_check CHECK (REGEXP_LIKE(public_id, '^[0-7][0-9A-HJKMNP-TV-Z]{25}$', 'c')),
                ADD CONSTRAINT variants_sku_check CHECK (CHAR_LENGTH(TRIM(sku)) > 0),
                ADD CONSTRAINT variants_price_check CHECK (price_minor > 0),
                ADD CONSTRAINT variants_compare_at_check CHECK (compare_at_minor IS NULL OR compare_at_minor > price_minor),
                ADD CONSTRAINT variants_currency_check CHECK (currency = 'MYR'),
                ADD CONSTRAINT variants_active_check CHECK (is_active IN (0, 1))
            SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('variants');
    }
};
