<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rubrique Bot Discord : présentation, fonctionnalités, commandes, patchnotes, état.
 * Aucune donnée du bot (PostgreSQL) n'est lue directement : seul le heartbeat signé alimente l'état.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bot_profiles', function (Blueprint $table) {
            $table->id();
            $table->text('description')->nullable();
            $table->text('objectives')->nullable();
            $table->string('invite_url')->nullable();
            $table->foreignId('avatar_media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('bot_features', function (Blueprint $table) {
            $table->id();
            $table->string('module', 40)->nullable();
            $table->string('title');
            $table->text('description')->nullable();
            $table->boolean('is_upcoming')->default(false);
            $table->string('status', 20)->default('draft');
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('bot_commands', function (Blueprint $table) {
            $table->id();
            $table->string('module', 40)->index();
            $table->string('name', 100)->unique();
            $table->string('description')->nullable();
            $table->json('options')->nullable();
            $table->string('source', 20)->default('manual');
            $table->unsignedInteger('position')->default(0);
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();
        });

        Schema::create('bot_releases', function (Blueprint $table) {
            $table->id();
            $table->string('version', 40)->unique();
            $table->string('title')->nullable();
            $table->longText('notes_md')->nullable();
            $table->timestamp('released_at')->nullable()->index();
            // manual : saisie dans l'admin ; bot : envoyée par le futur système de patchnotes du bot.
            $table->string('source', 20)->default('manual');
            $table->string('status', 20)->default('draft');
            $table->timestamps();
        });

        Schema::create('bot_status', function (Blueprint $table) {
            $table->id();
            $table->boolean('is_online')->default(false);
            $table->string('version', 40)->nullable();
            $table->timestamp('started_at')->nullable();
            $table->unsignedInteger('guild_count')->nullable();
            $table->unsignedInteger('member_count')->nullable();
            $table->unsignedInteger('active_modules')->nullable();
            $table->timestamp('last_heartbeat_at')->nullable();
            $table->timestamps();
        });

        Schema::create('bot_status_history', function (Blueprint $table) {
            $table->id();
            $table->boolean('is_online');
            $table->unsignedInteger('guild_count')->nullable();
            $table->unsignedInteger('member_count')->nullable();
            $table->timestamp('recorded_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bot_status_history');
        Schema::dropIfExists('bot_status');
        Schema::dropIfExists('bot_releases');
        Schema::dropIfExists('bot_commands');
        Schema::dropIfExists('bot_features');
        Schema::dropIfExists('bot_profiles');
    }
};
