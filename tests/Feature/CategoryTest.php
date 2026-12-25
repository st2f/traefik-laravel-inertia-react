<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_access_category_management(): void
    {
        $category = Category::factory()->create();
        $id = $category->categoryId;

        $this->get('/content/categories')->assertRedirect('/login');
        $this->post('/content/category', ['categoryName' => 'New'])->assertRedirect('/login');
        $this->patch("/content/category/{$id}", ['categoryId' => $id, 'categoryName' => 'Changed'])
            ->assertRedirect('/login');
        $this->post('/content/category/delete', ['categoryId' => $id])->assertRedirect('/login');

        $this->assertDatabaseCount('categories', 1);
        $this->assertSame($category->categoryName, $category->fresh()->categoryName);
    }

    public function test_categories_page_is_displayed(): void
    {
        $category = Category::factory()->create();

        $this
            ->actingAs(User::factory()->create())
            ->get('/content/categories')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Content/EditCategories')
                ->has('categories', 1)
                ->where('categories.0.categoryName', $category->categoryName));
    }

    public function test_a_category_can_be_created(): void
    {
        $this
            ->actingAs(User::factory()->create())
            ->post('/content/category', ['categoryName' => 'Testing'])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/content/categories');

        $this->assertSame('Testing', Category::sole()->categoryName);
    }

    public function test_a_category_can_be_renamed(): void
    {
        [$renamed, $other] = Category::factory()->count(2)->create();

        $this
            ->actingAs(User::factory()->create())
            ->patch("/content/category/{$renamed->categoryId}", [
                'categoryId' => $renamed->categoryId,
                'categoryName' => 'Renamed',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/content/categories');

        $this->assertSame('Renamed', $renamed->fresh()->categoryName);
        $this->assertSame($other->categoryName, $other->fresh()->categoryName);
    }

    public function test_a_category_name_is_required(): void
    {
        $category = Category::factory()->create();
        $this->actingAs(User::factory()->create())->from('/content/categories');

        $this->post('/content/category', ['categoryName' => ''])
            ->assertSessionHasErrors('categoryName')
            ->assertRedirect('/content/categories');

        $this->patch("/content/category/{$category->categoryId}", [
            'categoryId' => $category->categoryId,
            'categoryName' => '',
        ])
            ->assertSessionHasErrors('categoryName')
            ->assertRedirect('/content/categories');

        $this->assertDatabaseCount('categories', 1);
        $this->assertSame($category->categoryName, $category->fresh()->categoryName);
    }

    public function test_deleting_a_category_keeps_its_articles(): void
    {
        $category = Category::factory()->create();
        $article = Article::factory()->create(['category' => $category->categoryId]);

        $this
            ->actingAs(User::factory()->create())
            ->post('/content/category/delete', ['categoryId' => $category->categoryId])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/content/categories');

        $this->assertModelMissing($category);
        $this->assertModelExists($article);
    }

    public function test_renaming_or_deleting_an_unknown_category_returns_not_found(): void
    {
        $this->actingAs(User::factory()->create());

        $this->patch('/content/category/999', ['categoryId' => 999, 'categoryName' => 'Changed'])
            ->assertNotFound();
        $this->post('/content/category/delete', ['categoryId' => 999])->assertNotFound();
    }
}
