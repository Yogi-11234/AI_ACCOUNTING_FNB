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
        Schema::table('users', function (Blueprint $table): void {
            $table->string('username', 60)->nullable()->unique()->after('name');
            $table->foreignId('employee_id')
                ->nullable()
                ->unique()
                ->after('id')
                ->constrained('employees')
                ->nullOnDelete();
            $table->boolean('is_active')->default(true)->after('remember_token');
            $table->boolean('must_change_password')->default(false)->after('is_active');
            $table->timestamp('password_changed_at')->nullable()->after('must_change_password');
            $table->timestamp('last_login_at')->nullable()->after('password_changed_at');
            $table->timestamp('deactivated_at')->nullable()->after('last_login_at');
            $table->foreignId('deactivated_by')
                ->nullable()
                ->after('deactivated_at')
                ->constrained('users')
                ->nullOnDelete();
            $table->text('deactivation_reason')->nullable()->after('deactivated_by');
            $table->softDeletes();

            $table->index('is_active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropSoftDeletes();
            $table->dropForeign(['deactivated_by']);
            $table->dropForeign(['employee_id']);
            $table->dropIndex(['is_active']);
            $table->dropColumn([
                'username',
                'employee_id',
                'is_active',
                'must_change_password',
                'password_changed_at',
                'last_login_at',
                'deactivated_at',
                'deactivated_by',
                'deactivation_reason',
            ]);
        });
    }
};
