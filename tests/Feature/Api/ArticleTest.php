<?php

namespace Tests\Feature\Api;

use App\Models\Article;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ArticleTest extends TestCase
{
    use RefreshDatabase;

    public function test_articles_are_listed_without_their_content(): void
    {
        $articles = Article::factory()->count(2)->create();

        $response = $this->getJson('/api/articles');

        $response->assertOk()->assertJsonCount(2);

        foreach ($articles as $article) {
            $response->assertJsonFragment([
                'id' => $article->id,
                'title' => $article->title,
                'category' => $article->category,
            ]);
        }

        foreach ($response->json() as $item) {
            $this->assertEqualsCanonicalizing(
                ['id', 'title', 'category', 'created_at', 'updated_at'],
                array_keys($item),
            );
        }
    }

    public function test_article_list_is_an_empty_array_without_articles(): void
    {
        $this->getJson('/api/articles')->assertOk()->assertExactJson([]);
    }

    public function test_an_article_is_returned_with_its_content(): void
    {
        $article = Article::factory()->create();

        $this->getJson("/api/articles/{$article->id}")
            ->assertOk()
            ->assertExactJson([
                'id' => $article->id,
                'title' => $article->title,
                'category' => $article->category,
                'content' => $article->content,
                'created_at' => $article->created_at->toJSON(),
                'updated_at' => $article->updated_at->toJSON(),
            ]);
    }

    public function test_an_unknown_article_returns_not_found(): void
    {
        $this->getJson('/api/articles/999')
            ->assertNotFound()
            ->assertJsonPath('message', 'Not Found');
    }

    public function test_responses_carry_rate_limit_headers(): void
    {
        $this->getJson('/api/articles')
            ->assertHeader('X-RateLimit-Limit', 60)
            ->assertHeader('X-RateLimit-Remaining', 59);
    }

    public function test_the_article_api_is_read_only(): void
    {
        $article = Article::factory()->create();

        $this->postJson('/api/articles')->assertMethodNotAllowed();
        $this->patchJson("/api/articles/{$article->id}")->assertMethodNotAllowed();
        $this->deleteJson("/api/articles/{$article->id}")->assertMethodNotAllowed();

        $this->assertModelExists($article);
    }
}
