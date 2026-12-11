<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vendors', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 150);
            $table->string('legal_name', 180)->nullable();
            $table->string('vendor_type', 30)->default('supplier');
            $table->string('business_id_number', 60)->nullable();
            $table->text('description')->nullable();
            $table->string('email', 150)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('website', 255)->nullable();
            $table->foreignId('payment_term_id')
                ->nullable()
                ->constrained('payment_terms')
                ->restrictOnDelete();
            $table->date('registration_date')->nullable();
            $table->string('status', 30)->default('active');
            $table->text('status_reason')->nullable();
            $table->timestamp('status_changed_at')->nullable();
            $table->foreignId('status_changed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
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

            $table->index('name');
            $table->index('vendor_type');
            $table->index('status');
            $table->index('payment_term_id');
        });

        Schema::create('vendor_category_assignments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('vendor_id')
                ->constrained('vendors')
                ->cascadeOnDelete();
            $table->foreignId('vendor_category_id')
                ->constrained('vendor_categories')
                ->restrictOnDelete();
            $table->boolean('is_primary')->default(false);
            $table->timestamps();

            $table->unique(['vendor_id', 'vendor_category_id'], 'vendor_category_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vendor_category_assignments');
        Schema::dropIfExists('vendors');
    }
};
