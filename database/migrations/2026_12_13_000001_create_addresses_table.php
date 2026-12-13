<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('addresses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('recipient_name');
            $table->string('phone', 32);
            $table->string('line1');
            $table->string('line2')->nullable();
            $table->string('city');
            $table->char('postcode', 5);
            $table->string('state', 32);
            $table->string('zone_code', 16);
            $table->boolean('is_default')->default(false);
            $table->unsignedTinyInteger('default_marker')->nullable()
                ->storedAs('CASE WHEN is_default THEN 1 ELSE NULL END');
            $table->unique(['user_id', 'default_marker']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('addresses');
    }
};
