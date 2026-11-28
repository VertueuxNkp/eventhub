<?php

namespace Database\Seeders;

use App\Models\User;
use \App\Models\Categorie;
use \App\Models\Event;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $nomsCategories = ['Conférence', 'Formation', 'Meetup', 'Atelier', 'Hackathon', 'Webinaire',
        ];

        $categories = collect($nomsCategories)->map(function ($nom) {
            return Categorie::create(['nom' => $nom]);
        });

        // 2. Une quinzaine d'utilisateurs + 1 compte de test connu
        $testUser = User::factory()->create([
            'nom'      => 'Test',
            'prenom'   => 'Utilisateur',
            'email'    => 'test@example.com',
            'password' => Hash::make('password'),
        ]);

        $users = User::factory(15)->create()->push($testUser);

        // 3. Création des événements en recyclant les utilisateurs et catégories existants
        // a) 4 événements avec inscriptions ouvertes (places normales)
        $eventsOuverts = Event::factory(4)
            ->inscriptionsOuvertes()
            ->recycle($users)
            ->recycle($categories)
            ->create();

        // b) 2 événements avec inscriptions pas encore ouvertes (resteront sans inscrit)
        Event::factory(2)
            ->inscriptionsFutures()
            ->recycle($users)
            ->recycle($categories)
            ->create();

        // c) 2 événements dont les inscriptions sont fermées
        $eventsFermes = Event::factory(2)
            ->inscriptionsFermees()
            ->recycle($users)
            ->recycle($categories)
            ->create();

        // d) 3 événements déjà passés
        $eventsPasses = Event::factory(3)
            ->passe()
            ->recycle($users)
            ->recycle($categories)
            ->create();

        // e) 2 événements complets (petit nombre de places que l'on va remplir à 100%)
        $eventsComplets = Event::factory(2)
            ->complet()
            ->recycle($users)
            ->recycle($categories)
            ->create();

        // 4. Gestion des inscriptions (table pivot registrations)

        // Fonction utilitaire pour inscrire des participants valides
        $inscrireParticipants = function (Event $event, int $nbInscrits) use ($users) {
            // Exclut l'organisateur de l'événement
            $candidats = $users->where('id', '!=', $event->organizer_id);

            // Sécurité : ne jamais dépasser ni nombre_place, ni le nombre de candidats disponibles
            $maxPossible = min($nbInscrits, $event->nombre_place, $candidats->count());

            if ($maxPossible > 0) {
                // random($n) sélectionne $n éléments distincts (sans doublon)
                $participantsIds = $candidats->random($maxPossible)->pluck('id');
                $event->participants()->attach($participantsIds);
            }
        };

        // Remplissage partiel pour les événements ouverts, fermés et passés
        foreach ($eventsOuverts->merge($eventsFermes)->merge($eventsPasses) as $event) {
            $nbAleatoire = rand(1, min(8, $event->nombre_place - 1));
            $inscrireParticipants($event, $nbAleatoire);
        }

        // Remplissage à 100% pour les événements complets
        foreach ($eventsComplets as $event) {
            $inscrireParticipants($event, $event->nombre_place);
        }
    }
}
