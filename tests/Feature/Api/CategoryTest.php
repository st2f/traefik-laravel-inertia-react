<?php

namespace Tests\Feature\Api;

use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_categories_are_listed(): void
    {
        $first = Category::factory()->create();
        $second = Category::factory()->create();

        $this->getJson('/api/categories')
            ->assertOk()
            ->assertExactJson([
                ['categoryId' => $first->categoryId, 'categoryName' => $first->categoryName],
                ['categoryId' => $second->categoryId, 'categoryName' => $second->categoryName],
            ]);
    }

    public function test_a_category_is_returned(): void
    {
        $category = Category::factory()->create();

        $this->getJson("/api/categories/{$category->categoryId}")
            ->assertOk()
            ->assertExactJson([
                'categoryId' => $category->categoryId,
                'categoryName' => $category->categoryName,
            ]);
    }

    public function test_an_unknown_category_returns_not_found(): void
    {
        $this->getJson('/api/categories/999')->assertNotFound();
    }

    public function test_the_category_api_is_read_only(): void
    {
        $category = Category::factory()->create();

        $this->postJson('/api/categories')->assertMethodNotAllowed();
        $this->patchJson("/api/categories/{$category->categoryId}")->assertMethodNotAllowed();
        $this->deleteJson("/api/categories/{$category->categoryId}")->assertMethodNotAllowed();

        $this->assertModelExists($category);
    }
}
