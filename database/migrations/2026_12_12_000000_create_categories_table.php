<?php

declare(strict_types=1);

use App\Shared\Database\SchemaDialect;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Catalogue owns the platform-wide tree. No vendor or commission data lives here.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->collation(SchemaDialect::exact())->unique();
            $table->string('slug')->unique();
            $table->json('name');
            $table->boolean('is_active')->default(false);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps(6);

            // Each segment is a 26-character ULID and a slash. The composite
            // reference binds the prefix to the actual parent. Every edge
            // strictly increases the path length, ruling out cycles.
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->string('parent_path', 82)->collation(SchemaDialect::exact())->nullable();
            $table->string('path', 109)->collation(SchemaDialect::exact())
                ->storedAs(SchemaDialect::maria()
                    ? "CONCAT(COALESCE(parent_path, '/'), RTRIM(public_id), '/')"
                    : "CONCAT(COALESCE(parent_path, '/'), public_id, '/')");
            $table->unsignedTinyInteger('depth')->storedAs('CHAR_LENGTH(path) DIV 27');
            $table->index('path');
            $table->unique(['id', 'path']);
            $table->foreign(['parent_id', 'parent_path'])->references(['id', 'path'])
                ->on('categories')->restrictOnDelete()->restrictOnUpdate();
        });

        $publicIdCheck = SchemaDialect::publicIdCheck();
        DB::statement(<<<SQL
            ALTER TABLE categories
                ADD CONSTRAINT categories_public_id_check CHECK ({$publicIdCheck}),
                ADD CONSTRAINT categories_slug_check CHECK (CHAR_LENGTH(TRIM(slug)) > 0),
                ADD CONSTRAINT categories_parent_check CHECK ((parent_id IS NULL) = (parent_path IS NULL)),
                ADD CONSTRAINT categories_depth_check CHECK (depth BETWEEN 1 AND 3),
                ADD CONSTRAINT categories_active_check CHECK (is_active IN (0, 1)),
                ADD CONSTRAINT categories_name_check CHECK (JSON_SCHEMA_VALID('{
                    "type":"object",
                    "required":["en","ar","ms"],
                    "properties":{
                        "en":{"type":"string","minLength":1},
                        "ar":{"type":"string","minLength":1},
                        "ms":{"type":"string","minLength":1}
                    }
                }', name))
            SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
