<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ArticleTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_article_page_is_displayed_to_guests(): void
    {
        $article = Article::factory()->create();

        $this->get("/article/{$article->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Article')
                ->where('article.id', $article->id)
                ->where('article.title', $article->title)
                ->where('article.content', $article->content));
    }

    public function test_article_pages_return_not_found_for_an_unknown_article(): void
    {
        $this->get('/article/999')->assertNotFound();

        $this->actingAs(User::factory()->create())->get('/content/999')->assertNotFound();
    }

    public function test_home_and_dashboard_list_articles_without_their_content(): void
    {
        $article = Article::factory()->create();
        $this->actingAs(User::factory()->create());

        foreach (['/' => 'Home', '/dashboard' => 'Dashboard'] as $url => $component) {
            $this->get($url)
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->component($component)
                    ->has('articles', 1)
                    ->where('articles.0.title', $article->title)
                    ->missing('articles.0.content')
                    ->where('categories.0.categoryId', $article->category));
        }
    }

    public function test_guests_cannot_access_article_management(): void
    {
        $article = Article::factory()->create();

        $this->get('/content/new')->assertRedirect('/login');
        $this->get("/content/{$article->id}")->assertRedirect('/login');
        $this->post('/content/create', ['title' => 'New'])->assertRedirect('/login');
        $this->patch("/content/{$article->id}", ['title' => 'Changed'])->assertRedirect('/login');
        $this->delete("/content/{$article->id}")->assertRedirect('/login');

        $this->assertDatabaseCount('articles', 1);
        $this->assertSame($article->title, $article->fresh()->title);
    }

    public function test_new_and_edit_pages_are_displayed(): void
    {
        $article = Article::factory()->create();
        $this->actingAs(User::factory()->create());

        $this->get('/content/new')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Content/NewArticle')
                ->where('categories.0.categoryId', $article->category));

        $this->get("/content/{$article->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Content/EditArticle')
                ->where('article.id', $article->id)
                ->where('article.content', $article->content)
                ->where('categories.0.categoryId', $article->category));
    }

    public function test_an_article_can_be_created(): void
    {
        $category = Category::factory()->create();

        $response = $this
            ->actingAs(User::factory()->create())
            ->post('/content/create', [
                'title' => 'A new article',
                'category' => $category->categoryId,
                'content' => '# Heading',
            ]);

        $article = Article::sole();

        $response->assertSessionHasNoErrors()->assertRedirect("/content/{$article->id}");
        $this->assertSame('A new article', $article->title);
        $this->assertSame($category->categoryId, $article->category);
        $this->assertSame('# Heading', $article->content);
    }

    #[DataProvider('requiredFields')]
    public function test_an_article_cannot_be_created_without_a_required_field(string $field): void
    {
        $data = Article::factory()->make()->toArray();
        unset($data[$field]);

        $this
            ->actingAs(User::factory()->create())
            ->from('/content/new')
            ->post('/content/create', $data)
            ->assertSessionHasErrors([$field])
            ->assertRedirect('/content/new');

        $this->assertDatabaseCount('articles', 0);
    }

    public static function requiredFields(): array
    {
        return [
            'title' => ['title'],
            'category' => ['category'],
            'content' => ['content'],
        ];
    }

    #[DataProvider('invalidCategories')]
    public function test_an_invalid_category_is_rejected(string|int $category): void
    {
        $article = Article::factory()->create();
        $this->actingAs(User::factory()->create());

        $this->postJson('/content/create', [
            'title' => 'New',
            'category' => $category,
            'content' => 'Content',
        ])->assertUnprocessable()->assertJsonValidationErrors('category');

        $this->patchJson("/content/{$article->id}", ['category' => $category])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('category');

        $this->assertDatabaseCount('articles', 1);
        $this->assertSame($article->category, $article->fresh()->category);
    }

    public static function invalidCategories(): array
    {
        return [
            'not an integer' => ['category-name'],
            'unknown category' => [999],
        ];
    }

    public function test_an_article_can_be_edited_after_its_category_is_deleted(): void
    {
        $article = Article::factory()->create();
        Category::findOrFail($article->category)->delete();

        $this
            ->actingAs(User::factory()->create())
            ->patch("/content/{$article->id}", [
                'title' => 'Changed',
                'category' => (string) $article->category,
                'content' => $article->content,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect("/content/{$article->id}");

        $this->assertSame('Changed', $article->fresh()->title);
    }

    public function test_updating_one_field_leaves_the_others_unchanged(): void
    {
        $article = Article::factory()->create();

        $this
            ->actingAs(User::factory()->create())
            ->patch("/content/{$article->id}", ['title' => 'Changed'])
            ->assertSessionHasNoErrors()
            ->assertRedirect("/content/{$article->id}");

        $updated = $article->fresh();
        $this->assertSame('Changed', $updated->title);
        $this->assertSame($article->category, $updated->category);
        $this->assertSame($article->content, $updated->content);
    }

    public function test_empty_values_are_ignored_on_update(): void
    {
        $article = Article::factory()->create();

        $this
            ->actingAs(User::factory()->create())
            ->patch("/content/{$article->id}", ['title' => '', 'content' => 'Changed'])
            ->assertRedirect("/content/{$article->id}");

        $updated = $article->fresh();
        $this->assertSame($article->title, $updated->title);
        $this->assertSame('Changed', $updated->content);
    }

    public function test_an_article_can_be_deleted(): void
    {
        [$deleted, $kept] = Article::factory()->count(2)->create();

        $this
            ->actingAs(User::factory()->create())
            ->delete("/content/{$deleted->id}")
            ->assertRedirect('/dashboard');

        $this->assertModelMissing($deleted);
        $this->assertModelExists($kept);
    }

    public function test_visiting_a_link_cannot_delete_an_article(): void
    {
        $article = Article::factory()->create();

        $this
            ->actingAs(User::factory()->create())
            ->get("/content/delete/{$article->id}")
            ->assertNotFound();

        $this->assertModelExists($article);
    }

    public function test_updating_or_deleting_an_unknown_article_returns_not_found(): void
    {
        $this->actingAs(User::factory()->create());

        $this->patch('/content/999', ['title' => 'Changed'])->assertNotFound();
        $this->delete('/content/999')->assertNotFound();
    }
}
