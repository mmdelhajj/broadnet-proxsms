<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 24); // topup|charge|refund|adjustment
            $table->decimal('amount', 16, 4); // positive = credit, negative = debit
            $table->decimal('balance_after', 16, 4);
            $table->string('description')->nullable();
            $table->nullableMorphs('reference'); // e.g. message / campaign / invoice
            $table->timestamps();
            $table->index(['user_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
