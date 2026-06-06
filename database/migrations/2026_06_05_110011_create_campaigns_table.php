<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('campaigns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('type', 16)->default('plain'); // plain|voice|mms|whatsapp
            $table->text('body');
            $table->string('sender_id', 32)->nullable();
            $table->foreignId('gateway_id')->nullable()->constrained('sms_gateways')->nullOnDelete();
            $table->string('media_url')->nullable(); // MMS/WhatsApp media

            // Lifecycle. queuing -> queued -> sending -> done; or paused / failed.
            $table->string('status', 16)->default('queuing');

            // Scheduling / recurrence.
            $table->timestamp('scheduled_at')->nullable();
            $table->string('recurring', 16)->nullable(); // null|daily|weekly|monthly|yearly
            $table->timestamp('next_run_at')->nullable();

            // Counters (denormalised for fast reporting).
            $table->unsignedInteger('total')->default(0);
            $table->unsignedInteger('sent')->default(0);
            $table->unsignedInteger('delivered')->default(0);
            $table->unsignedInteger('failed')->default(0);
            $table->decimal('cost', 16, 4)->default(0);

            $table->unsignedInteger('speed_limit')->default(60); // msgs/min snapshot from plan
            $table->boolean('append_unsubscribe')->default(false);

            // Concurrency guard against the classic "stuck / double-send" bug.
            $table->timestamp('locked_at')->nullable();
            $table->string('lock_token', 64)->nullable();

            $table->timestamps();
            $table->index(['user_id', 'status']);
            $table->index(['status', 'scheduled_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('campaigns');
    }
};
