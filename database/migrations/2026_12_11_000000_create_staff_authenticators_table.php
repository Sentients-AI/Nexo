<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff_authenticators', function (Blueprint $table): void {
            $table->foreignId('user_id')->primary()->constrained('users')->restrictOnDelete();
            $table->text('encrypted_secret');
            $table->unsignedBigInteger('last_step');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_authenticators');
    }
};
