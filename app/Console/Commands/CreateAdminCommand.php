<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/**
 * Crée le compte administrateur, ou redonne le rôle admin à un compte existant
 * et change son mot de passe. L'inscription publique est désactivée : c'est
 * le seul moyen de créer un compte.
 */
#[Signature('portal:create-admin {--name= : Nom affiché} {--email= : Adresse de connexion}')]
#[Description('Crée ou met à jour le compte administrateur du portail')]
class CreateAdminCommand extends Command
{
    public function handle(): int
    {
        $email = (string) ($this->option('email') ?: $this->ask('Adresse e-mail'));
        $existing = User::query()->where('email', $email)->first();

        $name = (string) ($this->option('name') ?: ($existing === null ? $this->ask('Nom affiché') : $existing->name));
        $password = (string) $this->secret('Mot de passe');
        $confirmation = (string) $this->secret('Confirmation du mot de passe');

        $validator = Validator::make(
            ['name' => $name, 'email' => $email, 'password' => $password, 'password_confirmation' => $confirmation],
            [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'max:255'],
                'password' => ['required', 'confirmed', Password::min(12)],
            ],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = $existing ?? new User;
        $user->forceFill([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'role' => UserRole::Admin,
            'email_verified_at' => $user->email_verified_at ?? now(),
        ])->save();

        $this->info($existing === null
            ? "Compte administrateur créé pour {$email}."
            : "Compte {$email} mis à jour avec le rôle administrateur.");

        return self::SUCCESS;
    }
}
