<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('group_id')->constrained('contact_groups')->cascadeOnDelete();
            $table->string('phone', 32);
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('email')->nullable();
            $table->json('custom')->nullable();
            $table->boolean('subscribed')->default(true);
            $table->timestamps();

            // Prevent duplicate numbers within the same group (dedup on import).
            $table->unique(['group_id', 'phone']);
            $table->index(['user_id']);
            $table->index(['phone']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contacts');
    }
};
