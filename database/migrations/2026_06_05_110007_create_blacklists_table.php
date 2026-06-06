<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('blacklists', function (Blueprint $table) {
            $table->id();
            // user_id null = global blacklist (admin), otherwise per-customer.
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('phone', 32);
            $table->string('reason')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'phone']);
            $table->index(['phone']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blacklists');
    }
};
