<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EventResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nom' => $this->nom, 
            'description' => $this->description, 
            'lieu' => $this->lieu, 
            'debut_evenement' => $this->debut_evenement, 
            'fin_evenement' => $this->fin_evenement, 
            'debut_inscription' => $this->debut_inscription, 
            'fin_inscription' => $this->fin_inscription, 
            'nombre_place' => $this->nombre_place,
            'categorie_id' => $this->categorie_id,
            'categorie' => $this->whenLoaded('categorie', fn () => [
                'id' => $this->categorie->id,
                'nom' => $this->categorie->nom,
            ]),
            'organizer' => new UserResource($this->whenLoaded('organizer')),
            'participants_count' => $this->whenCounted('participants'),
        ];
    }
}
