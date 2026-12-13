<?php

use App\Models\GuideArticle;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('Bali Now lists only published articles that are ready to go live', function () {
    $publishedArticle = GuideArticle::factory()->create([
        'title' => 'A Guide to Ubud',
        'slug' => 'guide-to-ubud',
        'is_published' => true,
        'published_at' => now()->subDay(),
    ]);
    GuideArticle::factory()->create([
        'title' => 'Draft Guide',
        'slug' => 'draft-guide',
        'is_published' => false,
    ]);
    GuideArticle::factory()->create([
        'title' => 'Future Guide',
        'slug' => 'future-guide',
        'is_published' => true,
        'published_at' => now()->addDay(),
    ]);

    $this->get(route('bali-now.index'))
        ->assertOk()
        ->assertSee($publishedArticle->title)
        ->assertDontSee('Draft Guide')
        ->assertDontSee('Future Guide');
});

test('published Bali Now articles render SEO tags and sanitized article content', function () {
    $article = GuideArticle::factory()->create([
        'title' => 'Where to Stay in Ubud',
        'slug' => 'where-to-stay-in-ubud',
        'excerpt' => 'A practical guide to choosing where to stay in Ubud.',
        'body' => '<h2>Explore Ubud</h2><p>Choose a stay near the places you want to visit.</p><script>alert("unsafe")</script>',
        'is_published' => true,
        'published_at' => now()->subDay(),
    ]);

    $this->get(route('bali-now.show', ['article' => $article->slug]))
        ->assertOk()
        ->assertSee('<title>', false)
        ->assertSee($article->title)
        ->assertSee('<meta name="description"', false)
        ->assertSee('A practical guide to choosing where to stay in Ubud.')
        ->assertSee('Explore Ubud')
        ->assertDontSee('<script>alert("unsafe")</script>', false);
});

test('unpublished and scheduled articles cannot be opened', function () {
    $draft = GuideArticle::factory()->create([
        'slug' => 'private-bali-guide',
    ]);
    $scheduled = GuideArticle::factory()->create([
        'slug' => 'scheduled-bali-guide',
        'is_published' => true,
        'published_at' => now()->addDay(),
    ]);

    $this->get(route('bali-now.show', ['article' => $draft->slug]))
        ->assertNotFound();

    $this->get(route('bali-now.show', ['article' => $scheduled->slug]))
        ->assertNotFound();
});

test('home page displays up to six of the latest published Bali Now articles', function () {
    $articles = collect(range(1, 7))->map(function (int $number): GuideArticle {
        return GuideArticle::factory()->create([
            'title' => "Bali Guide {$number}",
            'slug' => "bali-guide-{$number}",
            'is_published' => true,
            'published_at' => now()->subDays($number),
        ]);
    });
    GuideArticle::factory()->create([
        'title' => 'Hidden Home Draft',
        'slug' => 'hidden-home-draft',
    ]);

    $this->get(route('catalog.index'))
        ->assertOk()
        ->assertSee(route('bali-now.index'), false)
        ->assertSeeInOrder(
            $articles->take(6)
                ->map(fn (GuideArticle $article): string => route('bali-now.show', ['article' => $article->slug]))
                ->all(),
            false,
        )
        ->assertDontSee(route('bali-now.show', ['article' => $articles[6]->slug]), false)
        ->assertDontSee('Hidden Home Draft');
});
