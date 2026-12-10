<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Aucun compte n'est créé ici : le compte administrateur se crée avec
     * « php artisan portal:create-admin », pour ne jamais laisser de compte
     * de test avec un mot de passe connu.
     */
    public function run(): void
    {
        $this->call(ReferenceDataSeeder::class);
    }
}
