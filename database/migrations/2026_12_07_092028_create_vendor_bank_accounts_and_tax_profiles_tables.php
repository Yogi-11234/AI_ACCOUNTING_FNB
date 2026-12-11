<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vendor_bank_accounts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('vendor_id')
                ->constrained('vendors')
                ->cascadeOnDelete();
            $table->string('bank_name', 100);
            $table->string('bank_code', 20)->nullable();
            $table->string('account_number', 50);
            $table->string('account_holder_name', 150);
            $table->string('branch_name', 120)->nullable();
            $table->string('currency', 10)->default('IDR');
            $table->boolean('is_primary')->default(false);
            $table->string('verification_status', 30)->default('pending');
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['vendor_id', 'is_primary']);
            $table->index('verification_status');
        });

        Schema::create('vendor_tax_profiles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('vendor_id')
                ->unique()
                ->constrained('vendors')
                ->cascadeOnDelete();
            $table->string('npwp', 30)->nullable();
            $table->boolean('is_pkp')->default(false);
            $table->string('tax_identification_number', 50)->nullable();
            $table->string('tax_registered_name', 150)->nullable();
            $table->text('tax_registered_address')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vendor_tax_profiles');
        Schema::dropIfExists('vendor_bank_accounts');
    }
};
