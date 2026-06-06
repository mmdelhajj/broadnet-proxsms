<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('description')->nullable();
            $table->decimal('subtotal', 16, 2)->default(0);
            $table->decimal('tax_percent', 6, 2)->default(0);
            $table->decimal('tax', 16, 2)->default(0);
            $table->decimal('total', 16, 2)->default(0);
            $table->string('currency', 3)->default('USD');
            // Credits added to the customer balance when this invoice is paid.
            $table->decimal('credit_amount', 16, 4)->default(0);
            $table->string('status', 16)->default('pending'); // pending|paid|failed|cancelled
            $table->string('gateway', 32)->nullable();
            $table->string('gateway_reference')->nullable()->index();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
