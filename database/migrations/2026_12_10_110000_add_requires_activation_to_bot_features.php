<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Les modules du bot marqués « à activer » sont inactifs sur un serveur tant
 * qu'un administrateur ne les a pas activés (`/module enable`).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bot_features', function (Blueprint $table) {
            $table->boolean('requires_activation')->default(false)->after('is_upcoming');
        });
    }

    public function down(): void
    {
        Schema::table('bot_features', function (Blueprint $table) {
            $table->dropColumn('requires_activation');
        });
    }
};
