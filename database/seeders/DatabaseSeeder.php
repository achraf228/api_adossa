<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Les paramètres de base sont toujours semés ; les données de DÉMONSTRATION jamais en production.
     * (Pas de WithoutModelEvents : le code de suivi des candidatures est généré par un événement du modèle.)
     */
    public function run(): void
    {
        $this->call(SettingsSeeder::class);

        if (! app()->isProduction()) {
            $this->call(DemoSeeder::class);
        }
    }
}
