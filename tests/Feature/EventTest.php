<?php

// Liste des tests à faire
// 1- Un utilisateur peut créer un évenement lorsqu'il est connecté.
// 2- Un utilisateur ne peut pas créer un événement lorsqu'il n'est pas connecté
// 3- Vérifer que tout les champs sont saisis avant de créer l'évenement
// 4- Vérifier la cohérence des dates
// 5- 

use App\Models\User;
use App\Models\Categorie;
use App\Models\Event;

test('un utilisateur connecté peut créer un évènement', function() {
    $user = User::factory()->create(); 
    $categorie = Categorie::factory()->create();

    
    $response = $this->actingAs($user)->postJson('/api/event', [
        'nom' => 'WeloEyaa',
        'description' => 'Evenement réunissant des dizaines d\'artistes internationaux pour des prestations devant un public',
        'lieu' => 'Cotonou', 
        'debut_evenement' => now()->addDays(15),
        'fin_evenement' => now()->addDays(20),
        'debut_inscription' => now()->addDays(5),
        'fin_inscription' => now()->addDays(10),
        'nombre_place' => 5000,
        'organizer_id' => $user->id,
        'categorie_id' => $categorie->id
    ]);

    $response->assertCreated();

    $this->assertDatabaseHas('events', [
        'nom' => 'WeloEyaa',
        'description' => 'Evenement réunissant des dizaines d\'artistes internationaux pour des prestations devant un public',
        'lieu' => 'Cotonou', 
        'nombre_place' => 5000,
        'organizer_id' => $user->id,
        'categorie_id' => $categorie->id
    ]);

});

test('un utilisateur non connecté ne peut pas créer un évènement', function() {
    $categorie = Categorie::factory()->create();

    $response = $this->postJson('/api/event', [
        'nom' => 'WeloEyaa',
        'description' => 'Evenement réunissant des dizaines d\'artistes internationaux pour des prestations devant un public',
        'lieu' => 'Cotonou', 
        'debut_evenement' => now()->addDays(15),
        'fin_evenement' => now()->addDays(20),
        'debut_inscription' => now()->addDays(5),
        'fin_inscription' => now()->addDays(10),
        'nombre_place' => 5000,
        'categorie_id' => $categorie->id
    ]);

    $response->assertUnauthorized();

    $this->assertDatabaseCount('events', 0);
});

test('inscription refusée si les inscriptions sont fermées', function () {
    $user = User::factory()->create();
    $event = Event::factory()->inscriptionsFermees()->create();

    $this->actingAs($user)->postJson("/api/event/{$event->id}/registration")->assertStatus(409);

    expect($event->participants()->count())->toBe(0);
});

test('inscription refusée si l\'événement est complet', function () {
    $event = Event::factory()->inscriptionsOuvertes()->create(['nombre_place' => 2]);
    $event->participants()->attach(User::factory()->count(2)->create());

    $this->actingAs(User::factory()->create())
        ->postJson("/api/event/{$event->id}/registration")->assertStatus(409);
});

test('l\'organisateur ne peut pas s\'inscrire', function () {
    $organisateur = User::factory()->create();
    $event = Event::factory()->inscriptionsOuvertes()->for($organisateur, 'organizer')->create();

    $this->actingAs($organisateur)
        ->postJson("/api/event/{$event->id}/registration")->assertForbidden();
});

test('un utilisateur inscrit peut se désinscrire', function () {
    $user = User::factory()->create();
    $event = Event::factory()->inscriptionsOuvertes()->create();
    $event->participants()->attach($user);

    $this->actingAs($user, 'sanctum')
        ->deleteJson("/api/event/{$event->id}/registration")
        ->assertNoContent();

    $this->assertDatabaseMissing('registrations', [
        'user_id' => $user->id,
        'event_id' => $event->id,
    ]);
});

test('un utilisateur non inscrit ne peut pas se désinscrire', function () {
    $user = User::factory()->create();
    $event = Event::factory()->inscriptionsOuvertes()->create();

    $this->actingAs($user, 'sanctum')
        ->deleteJson("/api/event/{$event->id}/registration")
        ->assertStatus(409);
});

// ---------------------------------------------------------------
// Utilitaire : données valides d'un événement (dates calculées au moment du test)
// ---------------------------------------------------------------
function donneesEvenement(array $surcharge = []): array
{
    return array_merge([
        'nom' => 'WeloEyaa',
        'description' => 'Evenement réunissant des dizaines d\'artistes internationaux',
        'lieu' => 'Cotonou',
        'debut_inscription' => now()->addDays(5),
        'fin_inscription' => now()->addDays(10),
        'debut_evenement' => now()->addDays(15),
        'fin_evenement' => now()->addDays(20),
        'nombre_place' => 50,
        'categorie_id' => Categorie::factory()->create()->id,
    ], $surcharge);
}

// ---------------------------------------------------------------
// Création : validation
// ---------------------------------------------------------------
test('la création échoue si les champs obligatoires sont absents', function () {
    $this->actingAs(User::factory()->create())
        ->postJson('/api/event', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors([
            'nom', 'description', 'lieu',
            'debut_inscription', 'fin_inscription',
            'debut_evenement', 'fin_evenement',
            'nombre_place', 'categorie_id',
        ]);

    $this->assertDatabaseCount('events', 0);
});

test('la création échoue si la fin des inscriptions est avant leur début', function () {
    $this->actingAs(User::factory()->create())
        ->postJson('/api/event', donneesEvenement([
            'debut_inscription' => now()->addDays(10),
            'fin_inscription' => now()->addDays(5),
        ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['fin_inscription']);
});

test('la création échoue si l\'événement commence avant la fin des inscriptions', function () {
    $this->actingAs(User::factory()->create())
        ->postJson('/api/event', donneesEvenement([
            'fin_inscription' => now()->addDays(10),
            'debut_evenement' => now()->addDays(8),
            'fin_evenement' => now()->addDays(9),
        ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['debut_evenement']);
});

test('la création échoue si la fin de l\'événement est avant son début', function () {
    $this->actingAs(User::factory()->create())
        ->postJson('/api/event', donneesEvenement([
            'debut_evenement' => now()->addDays(20),
            'fin_evenement' => now()->addDays(15),
        ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['fin_evenement']);
});

test('la création échoue si les inscriptions commencent dans le passé', function () {
    $this->actingAs(User::factory()->create())
        ->postJson('/api/event', donneesEvenement([
            'debut_inscription' => now()->subDays(2),
        ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['debut_inscription']);
});

test('la création échoue avec zéro place ou une catégorie inexistante', function () {
    $this->actingAs(User::factory()->create())
        ->postJson('/api/event', donneesEvenement([
            'nombre_place' => 0,
            'categorie_id' => 999999,
        ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['nombre_place', 'categorie_id']);
});

// ---------------------------------------------------------------
// Inscription
// ---------------------------------------------------------------
test('un utilisateur peut s\'inscrire pendant la période d\'inscription', function () {
    $user = User::factory()->create();
    $event = Event::factory()->inscriptionsOuvertes()->create();

    $this->actingAs($user)
        ->postJson("/api/event/{$event->id}/registration")
        ->assertCreated();

    $this->assertDatabaseHas('registrations', [
        'user_id' => $user->id,
        'event_id' => $event->id,
    ]);
});

test('un utilisateur ne peut pas s\'inscrire deux fois au même événement', function () {
    $user = User::factory()->create();
    $event = Event::factory()->inscriptionsOuvertes()->create();
    $event->participants()->attach($user);

    $this->actingAs($user)
        ->postJson("/api/event/{$event->id}/registration")
        ->assertStatus(409);

    expect($event->participants()->count())->toBe(1);
});

test('inscription refusée avant l\'ouverture des inscriptions', function () {
    $user = User::factory()->create();
    $event = Event::factory()->inscriptionsFutures()->create();

    $this->actingAs($user)
        ->postJson("/api/event/{$event->id}/registration")
        ->assertStatus(409);

    expect($event->participants()->count())->toBe(0);
});

// (le cas « après la fermeture » existe déjà : 'inscription refusée si les inscriptions sont fermées')

// ---------------------------------------------------------------
// Modification
// ---------------------------------------------------------------
test('l\'organisateur peut modifier son événement avec des données valides', function () {
    $organisateur = User::factory()->create();
    $event = Event::factory()->inscriptionsOuvertes()->for($organisateur, 'organizer')->create();

    $this->actingAs($organisateur)
        ->putJson("/api/event/{$event->id}", donneesEvenement(['nom' => 'Nouveau nom']))
        ->assertOk();

    $this->assertDatabaseHas('events', ['id' => $event->id, 'nom' => 'Nouveau nom']);
});

test('un autre utilisateur ne peut pas modifier l\'événement (données valides)', function () {
    $event = Event::factory()->inscriptionsOuvertes()->create();

    $this->actingAs(User::factory()->create())
        ->putJson("/api/event/{$event->id}", donneesEvenement(['nom' => 'Piraté']))
        ->assertForbidden();

    $this->assertDatabaseMissing('events', ['id' => $event->id, 'nom' => 'Piraté']);
});

test('un autre utilisateur reçoit 403 même avec des données invalides', function () {
    $event = Event::factory()->inscriptionsOuvertes()->create();

    $this->actingAs(User::factory()->create())
        ->putJson("/api/event/{$event->id}", donneesEvenement(['nom' => '']))
        ->assertForbidden();
});

test('l\'organisateur reçoit 422 s\'il envoie des données invalides', function () {
    $organisateur = User::factory()->create();
    $event = Event::factory()->inscriptionsOuvertes()->for($organisateur, 'organizer')->create();

    $this->actingAs($organisateur)
        ->putJson("/api/event/{$event->id}", donneesEvenement(['nom' => '']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['nom']);
});

test('la modification refuse des dates incohérentes', function () {
    $organisateur = User::factory()->create();
    $event = Event::factory()->inscriptionsOuvertes()->for($organisateur, 'organizer')->create();

    $this->actingAs($organisateur)
        ->putJson("/api/event/{$event->id}", donneesEvenement([
            'debut_evenement' => now()->addDays(20),
            'fin_evenement' => now()->addDays(15),
        ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['fin_evenement']);
});

test('on ne peut pas réduire les places en dessous du nombre d\'inscrits', function () {
    $organisateur = User::factory()->create();
    $event = Event::factory()->inscriptionsOuvertes()
        ->for($organisateur, 'organizer')
        ->create(['nombre_place' => 10]);
    $event->participants()->attach(User::factory()->count(3)->create());

    $this->actingAs($organisateur)
        ->putJson("/api/event/{$event->id}", donneesEvenement(['nombre_place' => 2]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['nombre_place']);

    // Limite exacte : autant de places que d'inscrits est accepté
    $this->actingAs($organisateur)
        ->putJson("/api/event/{$event->id}", donneesEvenement(['nombre_place' => 3]))
        ->assertOk();
});

// ---------------------------------------------------------------
// Suppression
// ---------------------------------------------------------------
test('l\'organisateur peut supprimer son événement', function () {
    $organisateur = User::factory()->create();
    $event = Event::factory()->inscriptionsOuvertes()->for($organisateur, 'organizer')->create();

    $this->actingAs($organisateur)
        ->deleteJson("/api/event/{$event->id}")
        ->assertNoContent();

    $this->assertDatabaseMissing('events', ['id' => $event->id]);
});

test('un autre utilisateur ne peut pas supprimer l\'événement', function () {
    $event = Event::factory()->inscriptionsOuvertes()->create();

    $this->actingAs(User::factory()->create())
        ->deleteJson("/api/event/{$event->id}")
        ->assertForbidden();

    $this->assertDatabaseHas('events', ['id' => $event->id]);
});

test('supprimer un événement supprime aussi ses inscriptions', function () {
    $organisateur = User::factory()->create();
    $event = Event::factory()->inscriptionsOuvertes()->for($organisateur, 'organizer')->create();
    $event->participants()->attach(User::factory()->count(3)->create());

    $this->actingAs($organisateur)
        ->deleteJson("/api/event/{$event->id}")
        ->assertNoContent();

    $this->assertDatabaseMissing('registrations', ['event_id' => $event->id]);
    $this->assertDatabaseCount('users', 4); // les utilisateurs restent
});

// ---------------------------------------------------------------
// Lecture : index et show
// ---------------------------------------------------------------
test('la liste des événements est paginée par 15', function () {
    
    $categorie = Categorie::factory()->create();
    Event::factory()->count(20)->for($categorie)->create();
    $user = User::factory()->create();

    $this->actingAs($user)->getJson('/api/event')
        ->assertOk()
        ->assertJsonCount(15, 'data')
        ->assertJsonPath('meta.total', 20)
        ->assertJsonPath('meta.last_page', 2);

    $this->actingAs($user)->getJson('/api/event?page=2')
        ->assertOk()
        ->assertJsonCount(5, 'data');
});

test('la liste des événements exige d\'être connecté', function () {
    $this->getJson('/api/event')->assertUnauthorized();
});

test('on peut consulter un événement avec son organisateur, sa catégorie et ses inscrits', function () {
    $event = Event::factory()->inscriptionsOuvertes()->create();
    $event->participants()->attach(User::factory()->count(2)->create());

    $this->actingAs(User::factory()->create())
        ->getJson("/api/event/{$event->id}")
        ->assertOk()
        ->assertJsonPath('data.id', $event->id)
        ->assertJsonPath('data.nom', $event->nom)
        ->assertJsonPath('data.organizer.id', $event->organizer_id)
        ->assertJsonPath('data.categorie.id', $event->categorie_id)
        ->assertJsonPath('data.participants_count', 2);
});

test('consulter un événement inexistant renvoie 404', function () {
    $this->actingAs(User::factory()->create())
        ->getJson('/api/event/999999')
        ->assertNotFound();
});