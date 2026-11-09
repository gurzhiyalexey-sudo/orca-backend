<?php

namespace Tests\Feature;

use App\Models\Recipe;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminRecipeTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $this->admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@orca.local',
            'password' => Hash::make('password'),
            'is_admin' => true,
        ]);

        $this->token = $this->admin->createToken('admin-token')->plainTextToken;
    }

    private function createTestImage(string $name = 'test.jpg'): UploadedFile
    {
        $content = base64_decode('/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////wgALCAABAAEBAREA/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxA=');
        return UploadedFile::fake()->createWithContent($name, $content);
    }

    public function test_admin_can_create_recipe(): void
    {
        $image = $this->createTestImage('salad.jpg');

        $payload = [
            'title' => 'Греческий салат',
            'intro' => 'Освежающий средиземноморский салат',
            'category' => 'Салаты',
            'cut_group' => 'cubes',
            'cut' => 'Кубики 9 × 9 мм',
            'short_cut' => 'Кубики 9 × 9',
            'time' => '15 мин',
            'image' => $image,
            'ingredients' => [
                ['name' => 'Огурцы', 'quantity' => '200 г · 2 шт.'],
                ['name' => 'Помидоры', 'quantity' => '200 г · 2 шт.'],
            ],
            'steps' => [
                ['title' => 'Шаг 1', 'body' => 'Нарезать огурцы', 'scale_oil' => 0],
            ],
            'footnote' => 'Свежие овощи',
            'tip_title' => 'Сыр фета',
            'tip' => 'Добавляйте в самом конце',
        ];

        $response = $this->withHeader('Authorization', "Bearer {$this->token}")
            ->post('/api/admin/recipes', $payload);

        $response->assertStatus(201)
            ->assertJsonPath('data.title', 'Греческий салат')
            ->assertJsonPath('data.slug', 'greceskii-salat');

        $recipe = Recipe::where('slug', 'greceskii-salat')->first();
        $this->assertNotNull($recipe);
        Storage::disk('public')->assertExists($recipe->image_path);
    }

    public function test_create_fails_with_invalid_image(): void
    {
        $fakeFile = UploadedFile::fake()->create('document.pdf', 100);

        $payload = [
            'title' => 'Салат',
            'intro' => 'Описание',
            'category' => 'Салаты',
            'cut_group' => 'cubes',
            'cut' => 'Кубики',
            'short_cut' => 'Кубики',
            'time' => '10 мин',
            'image' => $fakeFile,
            'ingredients' => [['name' => 'Ингредиент', 'quantity' => '100 г']],
            'steps' => [['title' => 'Шаг', 'body' => 'Текст', 'scale_oil' => 0]],
        ];

        $response = $this->withHeader('Authorization', "Bearer {$this->token}")
            ->postJson('/api/admin/recipes', $payload);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['image']);
    }

    public function test_admin_can_update_recipe_and_preserve_slug(): void
    {
        $oldImage = $this->createTestImage('old.jpg');
        $oldPath = $oldImage->store('recipes', 'public');

        $recipe = Recipe::create([
            'slug' => 'original-slug',
            'title' => 'Исходное название',
            'intro' => 'Исходное описание',
            'category' => 'Супы',
            'cut_group' => 'slices',
            'cut' => 'Тонкие ломтики',
            'short_cut' => 'Ломтики',
            'time' => '30 мин',
            'ingredients' => [['name' => 'Морковь', 'quantity' => '100 г']],
            'steps' => [['title' => 'Шаг', 'body' => 'Тело', 'scale_oil' => false]],
            'image_path' => $oldPath,
        ]);

        $newImage = $this->createTestImage('new.jpg');

        $updatePayload = [
            '_method' => 'PUT',
            'title' => 'Новое измененное название',
            'intro' => 'Новое описание',
            'category' => 'Супы',
            'cut_group' => 'slices',
            'cut' => 'Тонкие ломтики',
            'short_cut' => 'Ломтики',
            'time' => '35 мин',
            'image' => $newImage,
            'ingredients' => [['name' => 'Морковь свежая', 'quantity' => '150 г']],
            'steps' => [['title' => 'Шаг 1', 'body' => 'Нарезать тонкими ломтиками', 'scale_oil' => 0]],
        ];

        $response = $this->withHeader('Authorization', "Bearer {$this->token}")
            ->post("/api/admin/recipes/{$recipe->slug}", $updatePayload);

        $response->assertStatus(200)
            ->assertJsonPath('data.title', 'Новое измененное название')
            // Slug must remain unchanged!
            ->assertJsonPath('data.slug', 'original-slug');

        $recipe->refresh();
        $this->assertEquals('original-slug', $recipe->slug);

        // Old image should be deleted, new image should exist
        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($recipe->image_path);
    }

    public function test_admin_can_delete_recipe(): void
    {
        $image = $this->createTestImage('delete_me.jpg');
        $imagePath = $image->store('recipes', 'public');

        $recipe = Recipe::create([
            'slug' => 'recipe-to-delete',
            'title' => 'Будет удален',
            'intro' => 'Описание',
            'category' => 'Закуски',
            'cut_group' => 'sticks',
            'cut' => 'Соломка',
            'short_cut' => 'Соломка',
            'time' => '10 мин',
            'ingredients' => [['name' => 'Батат', 'quantity' => '100 г']],
            'steps' => [['title' => 'Шаг', 'body' => 'Нарезать', 'scale_oil' => false]],
            'image_path' => $imagePath,
        ]);

        Storage::disk('public')->assertExists($imagePath);

        $response = $this->withHeader('Authorization', "Bearer {$this->token}")
            ->deleteJson("/api/admin/recipes/{$recipe->slug}");

        $response->assertStatus(204);

        // Record removed from database
        $this->assertNull(Recipe::where('slug', 'recipe-to-delete')->first());

        // Image removed from disk
        Storage::disk('public')->assertMissing($imagePath);

        // Public route returns 404
        $checkPublic = $this->getJson('/api/recipes/recipe-to-delete');
        $checkPublic->assertStatus(404);
    }
}

