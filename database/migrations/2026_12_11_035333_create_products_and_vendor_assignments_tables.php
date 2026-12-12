<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->foreignId('product_category_id')
                ->constrained('product_categories')
                ->restrictOnDelete();
            $table->string('product_type', 30);
            $table->foreignId('base_unit_id')
                ->constrained('units_of_measurement')
                ->restrictOnDelete();
            $table->foreignId('purchase_unit_id')
                ->nullable()
                ->constrained('units_of_measurement')
                ->restrictOnDelete();
            $table->foreignId('preferred_vendor_id')
                ->nullable()
                ->constrained('vendors')
                ->nullOnDelete();
            $table->boolean('is_sellable')->default(false);
            $table->boolean('is_ingredient')->default(false);
            $table->boolean('is_purchasable')->default(false);
            $table->boolean('is_producible')->default(false);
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

            $table->index('name');
            $table->index('product_category_id');
            $table->index('product_type');
            $table->index('base_unit_id');
            $table->index('preferred_vendor_id');
            $table->index('is_ingredient');
            $table->index('is_sellable');
            $table->index('is_active');
        });

        Schema::create('product_vendor_assignments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')
                ->constrained('products')
                ->cascadeOnDelete();
            $table->foreignId('vendor_id')
                ->constrained('vendors')
                ->restrictOnDelete();
            $table->string('vendor_sku', 60)->nullable();
            $table->foreignId('order_unit_id')
                ->nullable()
                ->constrained('units_of_measurement')
                ->restrictOnDelete();
            $table->boolean('is_preferred')->default(false);
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['product_id', 'vendor_id'], 'product_vendor_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_vendor_assignments');
        Schema::dropIfExists('products');
    }
};
