<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRecipeRequest;
use App\Http\Requests\UpdateRecipeRequest;
use App\Http\Resources\RecipeResource;
use App\Models\Recipe;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class RecipeController extends Controller
{
    /**
     * Display a listing of recipes for admin.
     */
    public function index()
    {
        $recipes = Recipe::orderBy('id', 'asc')->get();
        return RecipeResource::collection($recipes);
    }

    /**
     * Display the specified recipe for editing.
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

    /**
     * Store a newly created recipe.
     */
    public function store(StoreRecipeRequest $request)
    {
        $validated = $request->validated();

        // Generate unique slug
        $baseSlug = Str::slug($validated['title']) ?: 'recipe';
        $slug = $baseSlug;
        $counter = 1;
        while (Recipe::where('slug', $slug)->exists()) {
            $counter++;
            $slug = "{$baseSlug}-{$counter}";
        }

        // Upload image
        $imageFile = $request->file('image');
        $ext = $imageFile->getClientOriginalExtension() ?: 'jpg';
        $imageFilename = Str::uuid() . '.' . $ext;
        $imagePath = $imageFile->storeAs('recipes', $imageFilename, 'public');

        // Normalize steps scale_oil
        $steps = array_map(function ($step) {
            return [
                'title' => $step['title'],
                'body' => $step['body'],
                'scale_oil' => filter_var($step['scale_oil'] ?? false, FILTER_VALIDATE_BOOLEAN),
            ];
        }, $validated['steps']);

        // Normalize ingredients
        $ingredients = array_map(function ($ing) {
            return [
                'name' => $ing['name'],
                'quantity' => $ing['quantity'],
            ];
        }, $validated['ingredients']);

        $recipe = Recipe::create([
            'slug' => $slug,
            'title' => $validated['title'],
            'intro' => $validated['intro'],
            'category' => $validated['category'],
            'cut_group' => $validated['cut_group'],
            'cut' => $validated['cut'],
            'short_cut' => $validated['short_cut'],
            'time' => $validated['time'],
            'ingredients' => $ingredients,
            'steps' => $steps,
            'footnote' => $validated['footnote'] ?? null,
            'tip_title' => $validated['tip_title'] ?? null,
            'tip' => $validated['tip'] ?? null,
            'image_path' => $imagePath,
        ]);

        return (new RecipeResource($recipe))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Update the specified recipe.
     */
    public function update(UpdateRecipeRequest $request, string $slug)
    {
        $validated = $request->validated();
        $disk = Storage::disk('public');

        $oldImageToDelete = null;
        $newUploadedPath = null;
        $recipe = null;

        try {
            DB::transaction(function () use (
                $request,
                $slug,
                $validated,
                $disk,
                &$recipe,
                &$oldImageToDelete,
                &$newUploadedPath
            ) {
                $recipe = Recipe::where('slug', $slug)->lockForUpdate()->first();

                if (!$recipe) {
                    abort(404, 'Рецепт не найден');
                }

                // Preserve original slug! Do NOT change slug on title update.
                $updateData = [
                    'title' => $validated['title'],
                    'intro' => $validated['intro'],
                    'category' => $validated['category'],
                    'cut_group' => $validated['cut_group'],
                    'cut' => $validated['cut'],
                    'short_cut' => $validated['short_cut'],
                    'time' => $validated['time'],
                    'footnote' => $validated['footnote'] ?? null,
                    'tip_title' => $validated['tip_title'] ?? null,
                    'tip' => $validated['tip'] ?? null,
                ];

                if (isset($validated['ingredients'])) {
                    $updateData['ingredients'] = array_map(function ($ing) {
                        return [
                            'name' => $ing['name'],
                            'quantity' => $ing['quantity'],
                        ];
                    }, $validated['ingredients']);
                }

                if (isset($validated['steps'])) {
                    $updateData['steps'] = array_map(function ($step) {
                        return [
                            'title' => $step['title'],
                            'body' => $step['body'],
                            'scale_oil' => filter_var($step['scale_oil'] ?? false, FILTER_VALIDATE_BOOLEAN),
                        ];
                    }, $validated['steps']);
                }

                // If replacing image
                if ($request->hasFile('image')) {
                    $imageFile = $request->file('image');
                    $ext = $imageFile->getClientOriginalExtension() ?: 'jpg';
                    $newUploadedPath = $imageFile->storeAs('recipes', Str::uuid() . '.' . $ext, 'public');

                    $oldImageToDelete = $recipe->image_path;
                    $updateData['image_path'] = $newUploadedPath;
                }

                $recipe->update($updateData);
            });

            // If transaction succeeded and new image was saved, delete old image
            if ($oldImageToDelete && $disk->exists($oldImageToDelete)) {
                try {
                    $disk->delete($oldImageToDelete);
                } catch (\Throwable $e) {
                    Log::warning("Не удалось удалить старое фото {$oldImageToDelete}: " . $e->getMessage());
                }
            }

            return new RecipeResource($recipe->fresh());
        } catch (\Throwable $e) {
            // Clean up newly uploaded image if transaction failed
            if ($newUploadedPath && $disk->exists($newUploadedPath)) {
                try {
                    $disk->delete($newUploadedPath);
                } catch (\Throwable $cleanupErr) {
                    Log::warning("Не удалось очистить загруженное фото {$newUploadedPath}: " . $cleanupErr->getMessage());
                }
            }

            if ($e->getCode() === 404 || $e->getMessage() === 'Рецепт не найден') {
                return response()->json(['message' => 'Рецепт не найден'], 404);
            }

            throw $e;
        }
    }

    /**
     * Remove the specified recipe.
     */
    public function destroy(string $slug)
    {
        $disk = Storage::disk('public');
        $imageToDelete = null;

        DB::transaction(function () use ($slug, &$imageToDelete) {
            $recipe = Recipe::where('slug', $slug)->lockForUpdate()->first();

            if (!$recipe) {
                abort(404, 'Рецепт не найден');
            }

            $imageToDelete = $recipe->image_path;
            $recipe->delete();
        });

        // After successful commit, delete image file
        if ($imageToDelete && $disk->exists($imageToDelete)) {
            try {
                $disk->delete($imageToDelete);
            } catch (\Throwable $e) {
                Log::warning("Не удалось удалить фото {$imageToDelete} рецепта {$slug}: " . $e->getMessage());
            }
        }

        return response()->noContent();
    }
}

