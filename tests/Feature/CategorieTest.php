<?php

// Liste des tests à écrire
// 1- Un utilisateur admin peut créer une categorie
// 2- Un utilisateur non admin ne peut pas créer une categorie
// 3- Tous les champs obligatoire pour une categorie
// 4- Impossible de créer deux catégories avec les mêmes noms
// 5- Un admin peut voir les catégories
// 6- Un simple utilisateur peut voir les catégories
// 7- Un admin peut modifier une categorie
// 8- Un simple utilisateur ne peut pas modifier une 
// 9- Tout les champs doivent être valides lors de la modification
// 9- Un admin peut supprimer une catégorie
// 10- Un simple utilisateur ne peut pas supprimer une catégorie
// 11- Un utilisateur non connecté ne peut pas créer une categorie
// 12- Impossible de modifier le nom d'une categorie par un nom existant
// 13- Modification qui garde le même nom
// 14- Un simple utilisateur non connecté peut voir la liste des categories

use App\Enums\Role;
use App\Models\Categorie;
use App\Models\User;

test('un utilisateur admin peut créer une categorie', function(){
    $user = User::factory()->create([
        'role' => Role::Admin,
    ]);

    $token = $user->createToken('test')->plainTextToken;

    $this->withToken($token)->postJson('/api/categorie', ['nom' => 'Weloveya'])->assertCreated();
    
    $this->assertDatabaseHas('categories',['nom' => 'Weloveya']);

});

test('un utilisateur nom admin ne peut pas créer une categorie', function(){
    $user = User::factory()->create();

    $token = $user->createToken('test')->plainTextToken;

    $this->withToken($token)->postJson('/api/categorie', ['nom' => 'Weloveya'])->assertForbidden();
    
    $this->assertDatabaseMissing('categories',['nom' => 'Weloveya']);

});


test('tout les champs obligatoire pour créer une categorie', function(){
    $user = User::factory()->create([
        'role' => Role::Admin,
    ]);

    $token = $user->createToken('test')->plainTextToken;

    $this->withToken($token)->postJson('/api/categorie', [])->assertUnprocessable()->assertJsonValidationErrors(['nom']);
    
    $this->assertDatabaseCount('categories',0);

});

test('impossible de créer deux catégories avec le même nom', function(){
    $user = User::factory()->create([
        'role' => Role::Admin,
    ]);

    $token = $user->createToken('test')->plainTextToken;
    
    Categorie::factory()->create([
        'nom' => 'Weloveya',
    ]);

    $this->withToken($token)->postJson('/api/categorie', ['nom' => 'Weloveya'])->assertUnprocessable()->assertJsonValidationErrors(['nom']);

    expect(Categorie::where('nom', 'Weloveya')->count())->toBe(1);


});


test('un utilisateur admin peut voir toutes les catégories', function(){
    $user = User::factory()->create([
        'role' => Role::Admin,
    ]);

    $token = $user->createToken('test')->plainTextToken;

    $this->withToken($token)->getJson('/api/categorie')->assertOk();
    
});


test('un simple utilisateur peut voir toutes les catégories', function(){
    $user = User::factory()->create();

    $token = $user->createToken('test')->plainTextToken;

    $this->withToken($token)->getJson('/api/categorie')->assertOk();
    
});


test('un utilisateur admin peut modifier une catégorie', function(){
    $user = User::factory()->create([
        'role' => Role::Admin,
    ]);

    $categorie = Categorie::factory()->create();

    $token = $user->createToken('test')->plainTextToken;

    $this->withToken($token)->putJson('/api/categorie/'.$categorie->id, ['nom'=>'EyaParty'])->assertOk();

    $this->assertDatabaseHas('categories', ['nom'=>'EyaParty']);
    
});

test('un simple utilisateur ne peut pas modifier une catégorie', function(){
    $user = User::factory()->create([]);

    $categorie = Categorie::factory()->create();

    $token = $user->createToken('test')->plainTextToken;

    $this->withToken($token)->putJson('/api/categorie/'.$categorie->id, ['nom'=>'EyaParty'])->assertForbidden();

    $this->assertDatabaseMissing('categories', ['nom'=>'EyaParty']);
    
});

test('tous les champs obligatoire pour modifier une catégorie', function(){
    $user = User::factory()->create([
        'role' => Role::Admin,
    ]);

    $categorie = Categorie::factory()->create();

    $token = $user->createToken('test')->plainTextToken;

    $this->withToken($token)->putJson('/api/categorie/'.$categorie->id, [])->assertUnprocessable()->assertJsonValidationErrors(['nom']);

    $this->assertDatabaseHas('categories', ['nom'=>$categorie->nom]);
    
});

test('un utilisateur admin peut supprimer une catégorie', function(){
    $user = User::factory()->create([
        'role' => Role::Admin,
    ]);

    $categorie = Categorie::factory()->create();

    $token = $user->createToken('test')->plainTextToken;

    $this->withToken($token)->deleteJson('/api/categorie/'.$categorie->id)->assertNoContent();

    $this->assertDatabaseMissing('categories', ['nom'=>$categorie->nom]);
    
});

test('un simple utilisateur ne peut pas supprimer une catégorie', function(){
    $user = User::factory()->create([]);

    $categorie = Categorie::factory()->create();

    $token = $user->createToken('test')->plainTextToken;

    $this->withToken($token)->deleteJson('/api/categorie/'.$categorie->id)->assertForbidden();

    $this->assertDatabaseHas('categories', ['nom'=>$categorie->nom]);
    
});

test('un utilisateur non connecté ne peut pas créer une catégorie', function(){
    $user = User::factory()->create([]);

    $this->postJson('/api/categorie', ['nom' => 'testevent'])->assertUnauthorized();

    $this->assertDatabaseMissing('categories', ['nom' => 'testevent']);
    
});

test('impossible de modifier le nom d\'une categorie par un nom existant', function(){
    $user = User::factory()->create([
        'role' => Role::Admin
    ]);

    $categorie = Categorie::factory()->create();

    $newcategorie = Categorie::factory()->create();

    $token = $user->createToken('test')->plainTextToken;

    $this->withToken($token)->putJson('/api/categorie/'.$newcategorie->id, ['nom' => $categorie->nom])->assertUnprocessable()->assertJsonValidationErrors(['nom']);

    expect(Categorie::where('nom', $categorie->nom)->count())->toBe(1); 
});

test('modification qui garde le même nom', function(){
    $user = User::factory()->create([
        'role' => Role::Admin
    ]);

    $categorie = Categorie::factory()->create();

    $token = $user->createToken('test')->plainTextToken;

    $this->withToken($token)->putJson('/api/categorie/'.$categorie->id, ['nom' => $categorie->nom])->assertOk();

    expect(Categorie::where('nom', $categorie->nom)->count())->toBe(1); 
});
