<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEventRequest;
use App\Http\Requests\UpdateEventRequest;
use App\Http\Resources\EventResource;
use App\Models\Event;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class EventController extends Controller
{
    public function index() : AnonymousResourceCollection {
        $events = Event::with(['organizer', 'categorie'])->withCount('participants')->paginate(15);
        return EventResource::collection($events);
    }

    public function show(Event $event) : EventResource{
        $event->load(['organizer', 'categorie'])->loadCount('participants');

        return new EventResource($event);
    }

    public function store(StoreEventRequest $request) : EventResource{
        $event = Event::create($request->validated());

        $event->load(['organizer', 'categorie'])->loadCount('participants');

        return (new EventResource($event));
    }

    public function update(UpdateEventRequest $request, Event $event) : JsonResponse {
        
        $event->update($request->validated());

        return response()->json([
            'event' => new EventResource($event)
        ], 200);
    }

    public function destroy(Event $event){

        Gate::authorize('update', $event);

        $event->delete();

        return response()->noContent();
    }
}
