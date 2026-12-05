<?php
namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthTest extends TestCase{
    use RefreshDatabase;

   
    public function test_login_retourne_user_et_token():void{
        $user = User::factory()->create([
            'password' => bcrypt('password123'),
        ]);

        $response = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'password123'
        ]);

        $response->assertOk()
                 ->assertJsonStructure(['user', 'token']);
    }

    public function test_login_echoue_avec_mauvais_mot_de_passe(){
        $user = User::factory()->create();

        $response = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => '123'
        ]);

        $response->assertStatus(422)->assertJsonValidationErrors('email');
    }

    public function test_route_protegee_refuse_sans_token(){
        $this->getJson('/api/me')->assertUnauthorized();
    }

    public function test_route_protege_accepte_avec_token(){
        $user = User::factory()->create();
        $token = $user->createToken('auth')->plainTextToken;

        $this->withHeader('Authorization', "Bearer $token")->getJson('/api/me')->assertOk();
    }

    public function test_acting_as_raccourci(){
      Sanctum::actingAs(User::Factory()->create());
      $this->getJson('/api/me')->assertOk();   
    }

    public function test_logout(){
        $user = User::factory()->create();
        $token = $user->createToken('auth')->plainTextToken;

        $this->withHeader('Authorization', "Bearer $token")->postJson('/api/logout')->assertOk();
    }
}