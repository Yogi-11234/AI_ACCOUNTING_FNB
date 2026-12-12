<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('unit_conversions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')
                ->nullable()
                ->constrained('products')
                ->cascadeOnDelete();
            $table->foreignId('from_unit_id')
                ->constrained('units_of_measurement')
                ->restrictOnDelete();
            $table->foreignId('to_unit_id')
                ->constrained('units_of_measurement')
                ->restrictOnDelete();
            $table->decimal('conversion_factor', 18, 6);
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

            $table->index(['product_id', 'from_unit_id', 'to_unit_id'], 'unit_conv_prod_from_to_idx');
            $table->index(['from_unit_id', 'to_unit_id'], 'unit_conv_from_to_idx');
            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('unit_conversions');
    }
};
