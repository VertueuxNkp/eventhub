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
        'debut_evenement' => '2026-12-20 05:05:05',
        'fin_evenement' => '2026-12-21 05:05:05',
        'debut_inscription' => '2026-12-15 05:05:05',
        'fin_inscription' => '2026-12-20 05:05:05',
        'nombre_place' => 5000,
        'organizer_id' => $user->id,
        'categorie_id' => $categorie->id
    ]);

    $response->assertCreated();

    $this->assertDatabaseHas('events', [
        'nom' => 'WeloEyaa',
        'description' => 'Evenement réunissant des dizaines d\'artistes internationaux pour des prestations devant un public',
        'lieu' => 'Cotonou', 
        'debut_evenement' => '2026-12-20 05:05:05',
        'fin_evenement' => '2026-12-21 05:05:05',
        'debut_inscription' => '2026-12-15 05:05:05',
        'fin_inscription' => '2026-12-20 05:05:05',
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
        'debut_evenement' => '2026-12-20',
        'fin_evenement' => '2026-12-21',
        'debut_inscription' => '2026-12-15 05:05:05',
        'fin_inscription' => '2026-12-20',
        'nombre_place' => 5000,
        'categorie_id' => $categorie->id
    ]);

    $response->assertUnauthorized();

    $this->assertDatabaseCount('events', 0);
});

test('un utilisateur peut s\'inscrire à un évènement', function() {
    $participant = User::factory()->create();
    $event = Event::factory()->create([
        'nombre_place' => 10
    ]); 

    
    $response = $this->actingAs($participant)->postJson('/api/event/'.$event->id.'/registration', [
        'user_id' => $participant->id,
        'event_id' => $event->id
    ]);

    $response->assertCreated();

});