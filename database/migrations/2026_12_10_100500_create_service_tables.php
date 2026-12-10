<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Services hébergés et leur disponibilité.
 * check_url et kuma_monitor_id restent côté serveur : jamais envoyés au navigateur.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('public_url')->nullable();
            $table->string('monitoring', 20)->default('none');
            $table->unsignedInteger('kuma_monitor_id')->nullable();
            $table->string('check_url')->nullable();
            $table->string('manual_status', 20)->nullable();
            $table->string('current_status', 20)->default('unknown');
            $table->unsignedInteger('last_response_ms')->nullable();
            $table->timestamp('last_checked_at')->nullable();
            $table->boolean('is_public')->default(true);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['is_public', 'position']);
        });

        Schema::create('service_checks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20);
            $table->unsignedInteger('response_ms')->nullable();
            $table->timestamp('checked_at');
            $table->index(['service_id', 'checked_at']);
        });

        Schema::create('service_daily_stats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->decimal('uptime_percent', 5, 2);
            $table->unsignedInteger('avg_response_ms')->nullable();
            $table->unsignedInteger('checks_count')->default(0);
            $table->unique(['service_id', 'date']);
        });

        Schema::create('service_incidents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20);
            $table->string('title');
            $table->text('note')->nullable();
            $table->timestamp('started_at');
            $table->timestamp('ended_at')->nullable();
            $table->boolean('is_public')->default(true);
            $table->timestamps();
            $table->index(['service_id', 'started_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_incidents');
        Schema::dropIfExists('service_daily_stats');
        Schema::dropIfExists('service_checks');
        Schema::dropIfExists('services');
    }
};
