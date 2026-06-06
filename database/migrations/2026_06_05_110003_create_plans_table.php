<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->decimal('price', 12, 2)->default(0);
            $table->string('billing_cycle', 16)->default('monthly'); // monthly|yearly|onetime
            $table->decimal('included_credits', 16, 4)->default(0);
            $table->unsignedInteger('speed_limit')->default(60); // messages per minute
            $table->unsignedInteger('sender_id_limit')->default(1);
            $table->json('features')->nullable();
            $table->json('allowed_sms_types')->nullable(); // [plain, voice, mms, whatsapp]
            $table->boolean('is_popular')->default(false);
            $table->boolean('no_expiry')->default(false);
            $table->boolean('is_active')->default(true);
            $table->boolean('dlt_required')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plans');
    }
};
