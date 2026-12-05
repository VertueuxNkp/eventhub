<?php
/*
// Liste des tests à faire
// 1- Un utilisateur peut créer un évenement lorsqu'il est connecté.
// 2- Un utilisateur ne peut pas créer un événement lorsqu'il n'est pas connecté
// 3- Vérifer que tout les champs sont saisis avant de créer l'évenement
// 4- Vérifier la cohérence des dates
// 5- 

use App\Models\User;
use App\Models\Event;

test('un utilisateur connecté peut créer un évènement', function() {
    $user = User::factory()->create(); 

    
    $response = $this->actingAs($user)->postJson('/api/event/store', [
        'nom' => 'WeloEyaa',
        'description' => 'Evenement réunissant des dizaines d\'artistes internationaux pour des prestations devant un public',
        'lieu' => 'Cotonou', 
        'debut_evenement' => '2026-12-20',
        'fin_evenement' => '2026-12-21',
        'debut_inscription' => '2026-12-15',
        'fin_inscription' => '2026-12-20',
        'nombre_place' => 5000,
    ]);

    $response->assertCreated();

});*/