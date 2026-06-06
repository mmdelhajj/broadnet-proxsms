<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sms_gateways', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('driver', 64); // log|generic_http|twilio|vonage|...
            // Encrypted at the model layer (encrypted:array cast).
            $table->text('settings')->nullable();
            $table->boolean('is_active')->default(true);

            // Routing rules: assign by type / country / customer.
            $table->json('sms_types')->nullable();        // [plain, voice, mms, whatsapp]
            $table->json('countries')->nullable();        // ["US","IN"] empty/null = any
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); // dedicate to a customer
            $table->unsignedInteger('priority')->default(100);
            $table->boolean('supports_inbound')->default(false);
            $table->timestamps();

            $table->index(['is_active', 'priority']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sms_gateways');
    }
};
