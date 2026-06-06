<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sender_ids', function (Blueprint $table) {
            // Which sending server (e.g. Broadnet) the sender was submitted to.
            $table->foreignId('gateway_id')->nullable()->after('status')
                ->constrained('sms_gateways')->nullOnDelete();
            // Last raw provider response / reason (admin-only).
            $table->text('provider_response')->nullable()->after('gateway_id');
            $table->timestamp('submitted_at')->nullable()->after('provider_response');
        });
    }

    public function down(): void
    {
        Schema::table('sender_ids', function (Blueprint $table) {
            $table->dropConstrainedForeignId('gateway_id');
            $table->dropColumn(['provider_response', 'submitted_at']);
        });
    }
};
