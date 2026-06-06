<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sender_ids', function (Blueprint $table) {
            $table->id();
            // user_id null = global/admin-provided sender id.
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('sender_id', 32);
            $table->string('status', 16)->default('pending'); // pending|approved|blocked
            $table->boolean('is_default')->default(false);
            $table->boolean('no_expiry')->default(true);
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'sender_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sender_ids');
    }
};
