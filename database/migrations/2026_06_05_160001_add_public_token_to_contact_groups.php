<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contact_groups', function (Blueprint $table) {
            $table->string('public_token', 40)->nullable()->unique()->after('name');
            $table->boolean('public_subscribe')->default(false)->after('public_token');
        });
    }

    public function down(): void
    {
        Schema::table('contact_groups', function (Blueprint $table) {
            $table->dropColumn(['public_token', 'public_subscribe']);
        });
    }
};
