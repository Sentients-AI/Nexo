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
        Schema::create('vendor_applications', function (Blueprint $table): void {
            $table->id();
            $table->ulid('public_id')->collation(SchemaDialect::exact())->unique();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->string('store_name', 120);
            $table->string('description', 4000);
            $table->string('contact_phone', 32);
            $table->string('category_focus', 120);
            $table->string('status', 16)->collation(SchemaDialect::exact())->default('submitted');
            $table->foreignId('decided_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->timestamp('decided_at', 6)->nullable();
            $table->text('decision_reason')->nullable();
            $table->unsignedTinyInteger('open_marker')->nullable()->storedAs("IF(`status` = 'submitted', 1, NULL)");
            $table->timestamps(6);
            $table->unique(['user_id', 'open_marker'], 'vendor_applications_one_open_per_user');
        });

        $publicIdCheck = SchemaDialect::publicIdCheck();
        DB::statement(<<<SQL
            ALTER TABLE vendor_applications
                ADD CONSTRAINT vendor_applications_public_id_check CHECK ({$publicIdCheck}),
                ADD CONSTRAINT vendor_applications_status_check CHECK (status IN ('submitted', 'approved', 'rejected')),
                ADD CONSTRAINT vendor_applications_decision_check CHECK (
                    (status = 'submitted' AND decided_by IS NULL AND decided_at IS NULL AND decision_reason IS NULL)
                    OR (status <> 'submitted' AND decided_by IS NOT NULL AND decided_at IS NOT NULL)
                ),
                ADD CONSTRAINT vendor_applications_rejection_reason_check CHECK (
                    status <> 'rejected' OR (decision_reason IS NOT NULL AND CHAR_LENGTH(TRIM(decision_reason)) > 0)
                )
            SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('vendor_applications');
    }
};
