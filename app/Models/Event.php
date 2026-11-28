<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Event extends Model
{
    Use HasFactory;
    protected function casts(): array
    {
        return [
            'debut_evenement'=> 'datetime', 
            'fin_evenement'=> 'datetime', 
            'debut_inscription'=> 'datetime', 
            'fin_inscription' => 'datetime'
        ];
    }
    protected $fillable = ['nom', 'description', 'lieu', 'debut_evenement', 'fin_evenement', 'debut_inscription', 'fin_inscription', 'nombre_place', 'organizer_id', 'categorie_id'];

    public function organizer(){
        return $this->belongsTo(User::class, 'organizer_id');
    }

    public function categorie(){
        return $this->belongsTo(Categorie::class);
    }

    public function participants(){
        return $this->belongsToMany(User::class, 'registrations')->withTimestamps();
    }

}
