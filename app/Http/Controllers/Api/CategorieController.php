<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Categorie;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class CategorieController extends Controller
{
    public function index(){
        $categories = Categorie::all();

        return response()->json($categories, 200);
    }

    public function store(Request $request){

        Gate::authorize('store', Categorie::class);

        $categorie = Categorie::create($request->validate([
            'nom' => ['required', 'string', 'unique:categories,nom', 'max:255'],
        ]));

        return response()->json($categorie, 201);
    }

    public function update(Request $request, $id){

        Gate::authorize('store', Categorie::class);

        $categorie = Categorie::findOrFail($id);

        $categorie->update($request->validate([
            'nom' => ['required', 'string', 'max:255', Rule::unique('categories', 'nom')->ignore($categorie->id)]
        ]));

        return response()->json($categorie, 200);
    }

    public function destroy($id){

        Gate::authorize('store', Categorie::class);

        $categorie = Categorie::findOrFail($id);
        if ($categorie->events()->exists()) {
            return response()->json(['message' => 'Cette catégorie contient des événements.'], 409);
        }

        $categorie->delete();

        return response()->noContent();
    }
}
