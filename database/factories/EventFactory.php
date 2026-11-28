<?php

namespace Database\Factories;

use App\Models\Categorie;
use App\Models\Event;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Event>
 */
class EventFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $debut_inscription = Carbon::instance(fake()->dateTimeBetween('-30days', '+30days'));

        $fin_inscription = $debut_inscription->copy()->addDays(rand(5, 15));

        $debut_evenement = $fin_inscription->copy()->addDays(rand(5,10));

        $fin_evenement = $debut_evenement->copy()->addHours(rand(2,10));

        return [
            'nom' => fake()->sentence(),
            'description' =>fake()->paragraph(3, true),
            'lieu' =>fake()->city(),
            'debut_evenement' =>$debut_evenement,
            'fin_evenement' => $fin_evenement,
            'debut_inscription' => $debut_inscription,
            'fin_inscription' => $fin_inscription,
            'nombre_place' => fake()->numberBetween(10, 100),
            'organizer_id' => User::factory(),
            'categorie_id' => Categorie::factory(),
        ];
    }

    //Inscription en cours et evenement à venir
    public function inscriptionsOuvertes() : static{
        return $this->state(function () {
            $debut_inscription = now()->subDays(rand(1,5));

            $fin_inscription = now()->addDays(rand(1,5));

            $debut_evenement = $fin_inscription->copy()->addDays(rand(2,10));

            $fin_evenement = $debut_evenement->copy()->addHours(rand(2,10));

            return [
                'debut_inscription' => $debut_inscription, 
                'fin_inscription' => $fin_inscription, 
                'debut_evenement' => $debut_evenement, 
                'fin_evenement' => $fin_evenement
            ];
        });
    }

    //inscription et evenement à venir
    public function inscriptionsFutures() : static{
        return $this->state(function () {
            $debut_inscription = now()->addDays(rand(2,15));

            $fin_inscription = $debut_inscription->copy()->addDays(rand(5,15));

            $debut_evenement = $fin_inscription->copy()->addDays(rand(2,10));

            $fin_evenement = $debut_evenement->copy()->addHours(rand(2,10));

            return[
                'debut_inscription' => $debut_inscription, 
                'fin_inscription' => $fin_inscription, 
                'debut_evenement' => $debut_evenement, 
                'fin_evenement' => $fin_evenement
            ];
        });
    }

    //inscription fermées et evenement à venir
    public function inscriptionsFermees() : static{
        return $this->state(function(){
            $fin_inscription = now()->subDays(rand(1,5));
            
            $debut_inscription = $fin_inscription->copy()->subDays(rand(5,15));

            $debut_evenement = $fin_inscription->copy()->addDays(rand(1,7));

            $fin_evenement = $debut_evenement->copy()->addHours(rand(2,10));
        
            return [
                'debut_inscription' => $debut_inscription, 
                'fin_inscription' => $fin_inscription, 
                'debut_evenement' => $debut_evenement, 
                'fin_evenement' => $fin_evenement
            ];
        });
    }

    //incsription et evenement à venir
    public function passe() : static {
        return $this->state(function () {
            $fin_evenement = now()->subDays(rand(1, 30));
            $debut_evenement = $fin_evenement->copy()->subHours(rand(2,10));
            $fin_inscription = $debut_evenement->copy()->subDays(rand(1,5));
            $debut_inscription = $fin_inscription->copy()->subDays(rand(5, 15));

            return [
                'debut_inscription' => $debut_inscription, 
                'fin_inscription' => $fin_inscription, 
                'debut_evenement' => $debut_evenement, 
                'fin_evenement' => $fin_evenement
            ];
        });
    }

    public function complet(): static
    {
        return $this->inscriptionsOuvertes()->state([
            'nombre_place' => rand(3, 5),
        ]);
    }
}
