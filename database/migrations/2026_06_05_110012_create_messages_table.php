<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('campaign_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('gateway_id')->nullable()->constrained('sms_gateways')->nullOnDelete();

            $table->string('direction', 8)->default('outbound'); // outbound|inbound
            $table->string('type', 16)->default('plain');
            $table->string('from', 32)->nullable();
            $table->string('to', 32);
            $table->text('body')->nullable();
            $table->string('media_url')->nullable();

            // Simplified status shown to customers (8 states).
            // queued|sending|sent|delivered|undelivered|failed|received|rejected
            $table->string('status', 16)->default('queued');
            $table->string('provider_message_id')->nullable()->index();
            $table->text('raw_response')->nullable();   // admin-only raw gateway payload
            $table->string('error')->nullable();

            $table->unsignedSmallInteger('segments')->default(1);
            $table->string('encoding', 8)->default('GSM7'); // GSM7|UCS2
            $table->decimal('cost', 16, 4)->default(0);

            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'direction', 'status']);
            $table->index(['campaign_id', 'status']);
            $table->index(['to']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('messages');
    }
};
