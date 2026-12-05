<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterRequest;
use App\Http\Requests\LoginRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(RegisterRequest $request) : JsonResponse{
        $donnees = $request->validated();

        $user = User::create($donnees);

        $token = $user->createToken('auth')->plainTextToken;

        return response()->json([
            'user' => new UserResource($user),
            'token' => $token
        ], 201);
    }    

    public function login(LoginRequest $request) : JsonResponse {
        if(!Auth::validate($request->validated())){
            throw ValidationException::withMessages([
                'email' => [__('auth.failed')],
            ]);
        }

        $user = User::where('email', $request->email)->first();

        return response()->json([
            'user' => new UserResource($user),
            'token' => $user->createToken('auth')->plainTextToken,
        ], 200);
    }

    public function logout(Request $request) : JsonResponse {
        $user = $request->user();

        $user->currentAccessToken()->delete();

        return response()->json([], 200);
    }

    public function me(Request $request) : JsonResponse{
        $user = $request->user();

        return response()->json([
            'user' => new UserResource($user)
        ], 200);
    }
}
