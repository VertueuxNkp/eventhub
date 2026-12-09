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