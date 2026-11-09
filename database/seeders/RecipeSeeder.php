<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use App\Models\Recipe;

class RecipeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $jsonPath = database_path('seeders/data/initial_recipes.json');
        $imagesSourceDir = database_path('seeders/data/recipes');
        $targetDisk = Storage::disk('public');

        if (!File::exists($jsonPath)) {
            $this->command->error("Файл {$jsonPath} не найден!");
            return;
        }

        // Ensure recipes storage folder exists
        if (!$targetDisk->exists('recipes')) {
            $targetDisk->makeDirectory('recipes');
        }

        $recipesData = json_decode(File::get($jsonPath), true);

        // Sort by initial number ascending
        usort($recipesData, function ($a, $b) {
            return ($a['number'] ?? 0) <=> ($b['number'] ?? 0);
        });

        foreach ($recipesData as $data) {
            $slug = $data['slug'];

            // Check if recipe already exists in database
            $existing = Recipe::where('slug', $slug)->first();
            if ($existing) {
                // Do not overwrite existing record or its custom image!
                continue;
            }

            // Copy initial image to public storage if it doesn't already exist
            $imageFilename = $data['image_filename'] ?? "{$slug}.jpg";
            $sourceImagePath = $imagesSourceDir . DIRECTORY_SEPARATOR . $imageFilename;
            $targetRelativePath = "recipes/{$imageFilename}";

            if (File::exists($sourceImagePath) && !$targetDisk->exists($targetRelativePath)) {
                $targetDisk->put($targetRelativePath, File::get($sourceImagePath));
            }

            Recipe::create([
                'slug' => $slug,
                'title' => $data['title'],
                'intro' => $data['intro'],
                'category' => $data['category'],
                'cut_group' => $data['cut_group'],
                'cut' => $data['cut'],
                'short_cut' => $data['short_cut'],
                'time' => $data['time'],
                'ingredients' => $data['ingredients'],
                'steps' => $data['steps'],
                'footnote' => $data['footnote'] ?? null,
                'tip_title' => $data['tip_title'] ?? null,
                'tip' => $data['tip'] ?? null,
                'image_path' => $targetRelativePath,
            ]);
        }
    }
}

