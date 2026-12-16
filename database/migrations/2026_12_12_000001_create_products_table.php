<?php

declare(strict_types=1);

use App\Shared\Database\SchemaDialect;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->collation(SchemaDialect::exact())->unique();
            $table->foreignId('vendor_id')->constrained()->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('category_id')->constrained()->restrictOnDelete()->restrictOnUpdate();
            $table->string('slug');
            $table->string('title');
            $table->text('description');
            $table->string('brand')->nullable();
            $table->string('status', 32)->collation(SchemaDialect::exact())->default('draft');
            $table->timestamp('blocked_at', 6)->nullable();
            $table->text('blocked_reason')->nullable();
            $table->timestamp('published_at', 6)->nullable();
            $table->timestamps(6);

            $table->unique(['vendor_id', 'slug']);
            // A variant references this pair so its vendor cannot differ from its product's.
            $table->unique(['id', 'vendor_id']);
            $table->index(['vendor_id', 'status']);
            $table->index(['category_id', 'status']);
        });

        $publicIdCheck = SchemaDialect::publicIdCheck();
        DB::statement(<<<SQL
            ALTER TABLE products
                ADD CONSTRAINT products_public_id_check CHECK ({$publicIdCheck}),
                ADD CONSTRAINT products_status_check CHECK (status IN ('draft', 'active', 'inactive')),
                ADD CONSTRAINT products_slug_check CHECK (CHAR_LENGTH(TRIM(slug)) > 0),
                ADD CONSTRAINT products_title_check CHECK (CHAR_LENGTH(TRIM(title)) > 0)
            SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
