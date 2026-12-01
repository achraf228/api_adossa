<?php

namespace Database\Seeders;

use App\Services\SettingService;
use Illuminate\Database\Seeder;

/** Uniquement des informations fournies par le comité dans le cahier des charges. Rien d'inventé. */
class SettingsSeeder extends Seeder
{
    public function run(SettingService $settings): void
    {
        $settings->update([
            'site_name' => 'ADOSSA-GADAO',
            'site_slogan' => 'Célébrer l’héritage, bâtir demain !',
            'committee_name' => 'Comité d’organisation de la fête traditionnelle de la préfecture de Tchaoudjo',
            'committee_email' => 'adossagadao1@gmail.com',
            'newsletter_enabled' => true,
        ]);
    }
}
