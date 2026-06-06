<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_gateways', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('driver', 32); // manual|stripe|paypal|razorpay|flutterwave
            $table->text('settings')->nullable(); // encrypted:array
            $table->boolean('is_active')->default(true);
            $table->boolean('test_mode')->default(true);
            $table->unsignedInteger('sort')->default(100);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_gateways');
    }
};
