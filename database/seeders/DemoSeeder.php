<?php

namespace Database\Seeders;

use App\Models\Announcement;
use App\Models\Candidate;
use App\Models\ContactMessage;
use App\Models\CulturalContent;
use App\Models\Discussion;
use App\Models\DiscussionReply;
use App\Models\Edition;
use App\Models\Media;
use App\Models\Memory;
use App\Models\NewsletterSubscriber;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

/**
 * DONNÉES DE DÉMONSTRATION — tout est préfixé « [DÉMO] » et n'a aucune valeur officielle.
 * Les comptes utilisent le mot de passe de SEED_DEMO_PASSWORD. Refuse de s'exécuter en production.
 */
class DemoSeeder extends Seeder
{
    private const PIXEL_PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

    public function run(): void
    {
        if (app()->isProduction()) {
            throw new \RuntimeException('DemoSeeder ne doit jamais être exécuté en production.');
        }

        $password = Hash::make((string) env('SEED_DEMO_PASSWORD', 'Demo-Password-1'));
        $mk = fn (string $name, string $email, string $role) => tap(new User(['name' => $name, 'email' => $email, 'password' => $password]), function (User $u) use ($role) {
            $u->role = \App\Enums\Role::from($role);
            $u->email_verified_at = now();
            $u->save();
        });

        $admin = User::where('email', 'admin@adossa-gadao.test')->first() ?? $mk('[DÉMO] Administrateur', 'admin@adossa-gadao.test', 'admin');
        $editor = User::where('email', 'editeur@adossa-gadao.test')->first() ?? $mk('[DÉMO] Éditeur', 'editeur@adossa-gadao.test', 'editor');
        $members = collect(range(1, 3))->map(fn ($i) => User::where('email', "membre$i@adossa-gadao.test")->first() ?? $mk("[DÉMO] Membre $i", "membre$i@adossa-gadao.test", 'member'));

        // Le mot de passe est déjà haché ci-dessus ; le cast « hashed » ne re-hache pas un hash bcrypt valide.
        $disk = Storage::disk(config('adossa.storage_disk'));
        $disk->put('demo/pixel.png', base64_decode(self::PIXEL_PNG));

        // Édition 2027 : dates, thème et programme tels que fournis dans le cahier des charges.
        $edition = Edition::firstOrCreate(['year' => 2027], [
            'title' => 'ADOSSA-GADAO 2027', 'theme' => 'Célébrer l’héritage, bâtir demain !', 'start_date' => '2027-01-08', 'end_date' => '2027-01-10',
            'status' => 'published', 'published_at' => now(), 'created_by' => $admin->id,
        ]);
        if ($edition->days()->doesntExist()) {
            foreach ([
                ['Vendredi 8 janvier', 'Célébration de Maouloud, festivités liées à l’anniversaire du prophète Mohamed.', '2027-01-08'],
                ['Samedi 9 janvier', 'Apothéose de la fête Gadao-Adossa : moisson et initiation pour l’immunisation contre le couteau.', '2027-01-09'],
                ['Dimanche 10 janvier', 'Kosso, danse des femmes dignitaires Tem.', '2027-01-10'],
            ] as $i => [$title, $desc, $date]) {
                $edition->days()->create(['title' => $title, 'description' => $desc, 'event_date' => $date, 'position' => $i]);
            }
        }

        // Culture : aucun texte historique inventé — uniquement des emplacements.
        foreach (['histoire' => 'Histoire d’Adossa-Gadao', 'gadao' => 'Le Gadao', 'kosso' => 'Le Kosso', 'tenues' => 'Tenues et symboles'] as $cat => $title) {
            CulturalContent::firstOrCreate(['slug' => "demo-$cat"], [
                'title' => "[DÉMO] $title", 'category' => $cat, 'excerpt' => 'Texte à fournir par le comité.',
                'content' => '[DÉMO] Texte à fournir par le comité.', 'status' => 'published', 'published_at' => now(), 'author_id' => $editor->id,
            ]);
        }

        // Candidatures fictives (photos = pixel de test).
        if (Candidate::count() === 0) {
            Candidate::factory()->create(['edition_id' => $edition->id, 'full_name' => '[DÉMO] Candidate en attente', 'photo' => 'demo/pixel.png']);
            Candidate::factory()->approved()->create(['edition_id' => $edition->id, 'full_name' => '[DÉMO] Candidate validée', 'photo' => 'demo/pixel.png']);
            Candidate::factory()->create(['edition_id' => $edition->id, 'full_name' => '[DÉMO] Candidate refusée', 'photo' => 'demo/pixel.png', 'status' => 'rejected', 'rejection_reason' => 'Démonstration']);
        }

        // Médias de test (fichier réel : image 1x1).
        if (Media::count() === 0) {
            foreach ([2026, 2025] as $year) {
                Media::factory()->published()->create(['title' => "[DÉMO] Image $year", 'file_path' => 'demo/pixel.png', 'year' => $year, 'category' => 'ceremony', 'uploaded_by' => $admin->id]);
            }
        }
        Announcement::firstOrCreate(['title' => '[DÉMO] Communiqué officiel'], ['edition_id' => $edition->id, 'description' => 'Communiqué de démonstration (sans document).', 'status' => 'published', 'published_at' => now(), 'created_by' => $admin->id]);

        // Communauté
        if (Discussion::count() === 0) {
            $d = Discussion::factory()->create(['user_id' => $members[0]->id, 'title' => '[DÉMO] Organiser le déplacement pour l’édition 2027', 'content' => 'Discussion de démonstration.']);
            DiscussionReply::factory()->create(['discussion_id' => $d->id, 'user_id' => $members[1]->id, 'content' => 'Réponse de démonstration.']);
            Discussion::factory()->create(['user_id' => $members[2]->id, 'title' => '[DÉMO] Bienvenue aux nouveaux membres', 'content' => 'Discussion de démonstration.']);
        }
        if (Memory::count() === 0) {
            Memory::factory()->published()->create(['user_id' => $members[0]->id, 'title' => '[DÉMO] Souvenir publié', 'content' => 'Témoignage de démonstration.']);
            Memory::factory()->create(['user_id' => $members[1]->id, 'title' => '[DÉMO] Souvenir en attente de modération']);
        }

        NewsletterSubscriber::firstOrCreate(['email' => 'abonne-demo@adossa-gadao.test'], ['status' => 'subscribed', 'consent_at' => now(), 'subscribed_at' => now(), 'unsubscribe_token' => str()->random(40)]);
        if (ContactMessage::count() === 0) {
            ContactMessage::factory()->create(['name' => '[DÉMO] Visiteur', 'subject' => '[DÉMO] Question sur le programme']);
        }
    }
}
