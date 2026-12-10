<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Event;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RegistrationController extends Controller
{
    /**
     * Inscrit l'utilisateur connecté à l'événement.
     * Laravel retrouve $event grâce à {event} dans l'URL (404 s'il n'existe pas).
     */
    public function store(Request $request, Event $event): JsonResponse
    {
        $user = $request->user();

        // Règle 1 : l'organisateur ne peut pas s'inscrire à son propre événement
        // (organizer_id ne change jamais : pas besoin de verrou pour celle-ci)
        if ($user->id === (int) $event->organizer_id) {
            return response()->json([
                'message' => 'Vous ne pouvez pas vous inscrire à votre propre événement.',
            ], 403);
        }

        return DB::transaction(function () use ($user, $event) {
            // On verrouille la ligne de l'événement et on la relit :
            // les autres inscriptions à ce même événement attendent ici.
            $event = Event::whereKey($event->id)->lockForUpdate()->first();

            // Règle 2 : une seule inscription par événement
            if ($event->participants()->where('user_id', $user->id)->exists()) {
                return response()->json([
                    'message' => 'Vous êtes déjà inscrit à cet événement.',
                ], 409);
            }

            // Règle 3 : l'événement ne doit pas être complet
            if ($event->participants()->count() >= $event->nombre_place) {
                return response()->json([
                    'message' => 'Cet événement est complet.',
                ], 409);
            }

            // Règle 4 : on doit être dans la période d'inscription
            if (now()->lt($event->debut_inscription) || now()->gt($event->fin_inscription)) {
                return response()->json([
                    'message' => 'Les inscriptions ne sont pas ouvertes pour cet événement.',
                ], 409);
            }

            // Toutes les règles sont respectées : on crée la ligne dans registrations
            $event->participants()->attach($user->id);

            return response()->json([
                'message' => 'Inscription enregistrée.',
            ], 201);
        });
    }

    public function destroy(Request $request, Event $event)
    {
        $user = $request->user();

        // Vérifie que l'utilisateur est bien inscrit à cet événement
        if (!$event->participants()->where('user_id', $user->id)->exists()) {
            return response()->json([
                'message' => 'Vous n\'êtes pas inscrit à cet événement.'
            ], 409);
        }

        // Supprime l'inscription
        $event->participants()->detach($user->id);

        return response()->noContent(); // 204
    }
}