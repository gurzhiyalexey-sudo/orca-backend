<?php

namespace Tests\Feature;

use App\Models\Recipe;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicRecipeTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_get_public_recipes_list(): void
    {
        Recipe::create([
            'slug' => 'test-recipe-1',
            'title' => 'Тестовый рецепт 1',
            'intro' => 'Описание рецепта 1',
            'category' => 'Салаты',
            'cut_group' => 'cubes',
            'cut' => 'Кубики 6x6',
            'short_cut' => 'Кубики 6x6',
            'time' => '15 мин',
            'ingredients' => [['name' => 'Огурец', 'quantity' => '100 г']],
            'steps' => [['title' => 'Шаг 1', 'body' => 'Нарезать огурец', 'scale_oil' => false]],
            'image_path' => 'recipes/test.jpg',
        ]);

        $response = $this->getJson('/api/recipes');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'slug',
                        'title',
                        'category',
                        'cut_group',
                        'cut',
                        'short_cut',
                        'time',
                        'image_url',
                    ],
                ],
            ])
            ->assertJsonFragment([
                'slug' => 'test-recipe-1',
                'title' => 'Тестовый рецепт 1',
            ]);
    }

    public function test_can_get_single_recipe_by_slug(): void
    {
        Recipe::create([
            'slug' => 'olivier',
            'title' => 'Оливье с колбасой',
            'intro' => 'Праздничный салат',
            'category' => 'Салаты',
            'cut_group' => 'cubes',
            'cut' => 'Кубики 6x6',
            'short_cut' => 'Кубики 6x6',
            'time' => '25 мин',
            'ingredients' => [
                ['name' => 'Колбаса', 'quantity' => '200 г'],
                ['name' => 'Картофель', 'quantity' => '300 г'],
            ],
            'steps' => [
                ['title' => 'Шаг 1', 'body' => 'Нарезать колбасу', 'scale_oil' => false],
            ],
            'image_path' => 'recipes/olivier.jpg',
        ]);

        $response = $this->getJson('/api/recipes/olivier');

        $response->assertStatus(200)
            ->assertJsonPath('data.slug', 'olivier')
            ->assertJsonPath('data.title', 'Оливье с колбасой')
            ->assertJsonPath('data.ingredients.0.name', 'Колбаса')
            ->assertJsonPath('data.image_url', '/storage/recipes/olivier.jpg');
    }

    public function test_returns_404_for_nonexistent_recipe(): void
    {
        $response = $this->getJson('/api/recipes/unknown-slug');

        $response->assertStatus(404);
    }

    public function test_post_to_public_recipes_returns_405(): void
    {
        $response = $this->postJson('/api/recipes', [
            'title' => 'Should fail',
        ]);

        $response->assertStatus(405);
    }
}

