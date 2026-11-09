<?php

namespace App\Http\Controllers;

use App\Models\Recipe;
use App\Http\Resources\RecipeCardResource;
use App\Http\Resources\RecipeResource;
use Illuminate\Http\JsonResponse;

class PublicRecipeController extends Controller
{
    /**
     * Display a listing of recipes for the public catalog.
     * Order by id ascending (new recipes appear at the end).
     */
    public function index()
    {
        $recipes = Recipe::orderBy('id', 'asc')->get();
        return RecipeCardResource::collection($recipes);
    }

    /**
     * Display the specified recipe by slug.
     */
    public function show(string $slug)
    {
        $recipe = Recipe::where('slug', $slug)->first();

        if (!$recipe) {
            return response()->json([
                'message' => 'Рецепт не найден',
            ], 404);
        }

        return new RecipeResource($recipe);
    }
}

