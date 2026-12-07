<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table): void {
            $table->id();
            $table->string('employee_number', 30)->unique();
            $table->string('full_name', 120);
            $table->string('email', 150)->nullable()->unique();
            $table->string('phone', 30)->nullable();
            $table->text('address')->nullable();
            $table->foreignId('department_id')
                ->constrained('departments')
                ->restrictOnDelete();
            $table->foreignId('position_id')
                ->constrained('positions')
                ->restrictOnDelete();
            $table->foreignId('organizational_unit_id')
                ->constrained('organizational_units')
                ->restrictOnDelete();
            $table->string('employment_status', 30)->default('active');
            $table->date('join_date')->nullable();
            $table->date('end_date')->nullable();
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('organizational_unit_id');
            $table->index('department_id');
            $table->index('position_id');
            $table->index('employment_status');
            $table->index('is_active');
        });

        Schema::create('employee_transfers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('employee_id')
                ->constrained('employees')
                ->restrictOnDelete();
            $table->foreignId('from_organizational_unit_id')
                ->nullable()
                ->constrained('organizational_units')
                ->nullOnDelete();
            $table->foreignId('to_organizational_unit_id')
                ->constrained('organizational_units')
                ->restrictOnDelete();
            $table->foreignId('from_department_id')
                ->nullable()
                ->constrained('departments')
                ->nullOnDelete();
            $table->foreignId('to_department_id')
                ->constrained('departments')
                ->restrictOnDelete();
            $table->foreignId('from_position_id')
                ->nullable()
                ->constrained('positions')
                ->nullOnDelete();
            $table->foreignId('to_position_id')
                ->constrained('positions')
                ->restrictOnDelete();
            $table->date('effective_date');
            $table->text('reason')->nullable();
            $table->foreignId('transferred_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();

            $table->index('employee_id');
            $table->index('to_organizational_unit_id');
            $table->index('effective_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('employee_transfers');
        Schema::dropIfExists('employees');
    }
};
