<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('email_templates', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();   // welcome|low_balance|campaign_completed|...
            $table->string('name');
            $table->string('subject');
            $table->text('body');               // supports {placeholders}
            $table->boolean('enabled')->default(true);
            $table->timestamps();
        });

        Schema::create('credit_transfers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('from_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('to_user_id')->constrained('users')->cascadeOnDelete();
            $table->decimal('amount', 16, 4);
            $table->decimal('fee', 16, 4)->default(0);
            $table->string('note')->nullable();
            $table->timestamps();
            $table->index(['from_user_id']);
            $table->index(['to_user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('credit_transfers');
        Schema::dropIfExists('email_templates');
    }
};
