<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Sub-account support: a sub-account points at its parent customer.
            $table->foreignId('parent_id')->nullable()->after('id')
                ->constrained('users')->nullOnDelete();
            $table->decimal('balance', 16, 4)->default(0)->after('password');
            $table->string('currency', 3)->default('USD')->after('balance');
            $table->string('timezone', 64)->default('UTC')->after('currency');
            $table->string('phone', 32)->nullable()->after('timezone');
            $table->string('company')->nullable()->after('phone');
            $table->string('status', 16)->default('active')->after('company'); // active|suspended|pending
            $table->foreignId('plan_id')->nullable()->after('status');
            $table->boolean('is_admin')->default(false)->after('plan_id');
            $table->string('two_factor_secret')->nullable()->after('is_admin');
            $table->boolean('two_factor_enabled')->default(false)->after('two_factor_secret');
            $table->index(['parent_id']);
            $table->index(['status']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('parent_id');
            $table->dropColumn([
                'balance', 'currency', 'timezone', 'phone', 'company',
                'status', 'plan_id', 'is_admin', 'two_factor_secret', 'two_factor_enabled',
            ]);
        });
    }
};
