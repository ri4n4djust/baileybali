<?php

use App\Filament\Resources\GuideArticles\Pages\CreateGuideArticle;
use App\Filament\Resources\GuideArticles\Pages\EditGuideArticle;
use App\Models\GuideArticle;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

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

test('admin can upload a gallery and choose or change its thumbnail', function () {
    Storage::fake(config('filesystems.media_disk'));
    $this->actingAs(User::factory()->create());
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    Livewire::test(CreateGuideArticle::class)
        ->fillForm([
            'title' => 'Gallery Guide',
            'slug' => 'gallery-guide',
            'body' => '<p>Guide content</p>',
            'is_published' => true,
            'gallery' => [UploadedFile::fake()->image('first.jpg'), UploadedFile::fake()->image('second.jpg')],
        ])
        ->fillForm(['thumbnail_choice' => '1'])
        ->call('create')
        ->assertHasNoFormErrors();

    $article = GuideArticle::query()->where('slug', 'gallery-guide')->firstOrFail();
    expect($article->gallery)->toHaveCount(2)
        ->and($article->thumbnail)->toBe($article->gallery[1]);
    Storage::disk(config('filesystems.media_disk'))->assertExists($article->gallery);

    Livewire::test(EditGuideArticle::class, ['record' => $article->id])
        ->fillForm(['title' => 'Updated Gallery Guide'])
        ->call('save')
        ->assertHasNoFormErrors();
    expect($article->fresh()->thumbnail)->toBe($article->gallery[1]);

    Livewire::test(EditGuideArticle::class, ['record' => $article->id])
        ->fillForm(['thumbnail_choice' => '0'])
        ->call('save')
        ->assertHasNoFormErrors();
    expect($article->fresh()->thumbnail)->toBe($article->gallery[0]);
    Storage::disk(config('filesystems.media_disk'))->assertExists($article->gallery);

    $removed = $article->gallery[0];
    $remaining = $article->gallery[1];
    Livewire::test(EditGuideArticle::class, ['record' => $article->id])
        ->fillForm(['gallery' => [$remaining]])
        ->assertFormSet(['thumbnail_choice' => null])
        ->fillForm(['thumbnail_choice' => '0'])
        ->call('save')
        ->assertHasNoFormErrors();
    expect($article->fresh()->thumbnail)->toBe($remaining)
        ->and($article->fresh()->gallery)->toBe([$remaining]);
    Storage::disk(config('filesystems.media_disk'))->assertMissing($removed);
    Storage::disk(config('filesystems.media_disk'))->assertExists($remaining);

    Livewire::test(EditGuideArticle::class, ['record' => $article->id])
        ->fillForm(['gallery' => []])
        ->call('save')
        ->assertHasNoFormErrors();
    expect($article->fresh()->thumbnail)->toBeNull()
        ->and($article->fresh()->gallery)->toBe([]);
    Storage::disk(config('filesystems.media_disk'))->assertMissing($remaining);
});

test('admin must choose a thumbnail that belongs to the gallery', function () {
    Storage::fake(config('filesystems.media_disk'));
    $this->actingAs(User::factory()->create());
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $form = [
        'title' => 'Gallery Guide',
        'slug' => 'gallery-guide',
        'body' => '<p>Guide content</p>',
        'gallery' => [UploadedFile::fake()->image('photo.jpg')],
    ];

    Livewire::test(CreateGuideArticle::class)->fillForm($form)->call('create')
        ->assertHasFormErrors(['thumbnail_choice' => 'required']);
    Livewire::test(CreateGuideArticle::class)->fillForm($form)->fillForm(['thumbnail_choice' => '5'])->call('create')
        ->assertHasFormErrors(['thumbnail_choice']);
    $this->assertDatabaseCount('guide_articles', 0);
});

test('an article cannot use another article gallery file by tampering with the upload state', function () {
    Storage::fake(config('filesystems.media_disk'));
    Storage::disk(config('filesystems.media_disk'))->put('bali-now/gallery/other.jpg', 'other');
    $this->actingAs(User::factory()->create());
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $article = GuideArticle::factory()->create(['gallery' => [], 'thumbnail' => null]);

    Livewire::test(EditGuideArticle::class, ['record' => $article->id])
        ->fillForm(['gallery' => ['bali-now/gallery/other.jpg']])
        ->fillForm(['thumbnail_choice' => '0'])
        ->call('save')
        ->assertHasFormErrors(['gallery']);

    expect($article->fresh()->gallery)->toBe([])
        ->and($article->fresh()->thumbnail)->toBeNull();
    Storage::disk(config('filesystems.media_disk'))->assertExists('bali-now/gallery/other.jpg');
});

test('article gallery is displayed on the detail page while cards use the selected thumbnail', function () {
    Storage::fake(config('filesystems.media_disk'));
    $article = GuideArticle::factory()->create([
        'title' => 'Gallery Guide',
        'slug' => 'gallery-guide',
        'is_published' => true,
        'published_at' => now()->subDay(),
        'gallery' => ['bali-now/gallery/first.jpg', 'bali-now/gallery/second.jpg'],
        'thumbnail' => 'bali-now/gallery/second.jpg',
    ]);

    $this->get(route('bali-now.show', $article->slug))->assertOk()
        ->assertSee('bali-now/gallery/first.jpg', false)
        ->assertSee('bali-now/gallery/second.jpg', false)
        ->assertSee('Article gallery');
    $this->get(route('bali-now.index'))->assertOk()
        ->assertSee('bali-now/gallery/second.jpg', false)
        ->assertDontSee('bali-now/gallery/first.jpg', false);
    $this->get(route('catalog.index'))->assertOk()
        ->assertSee('bali-now/gallery/second.jpg', false)
        ->assertDontSee('bali-now/gallery/first.jpg', false);
});

test('article detail initially shows five gallery photos and offers the remaining photos', function () {
    Storage::fake(config('filesystems.media_disk'));
    $gallery = array_map(fn ($number) => "bali-now/gallery/photo-{$number}.jpg", range(1, 7));
    $article = GuideArticle::factory()->create([
        'title' => 'Gallery Guide',
        'slug' => 'gallery-guide',
        'is_published' => true,
        'published_at' => now()->subDay(),
        'gallery' => $gallery,
        'thumbnail' => $gallery[0],
    ]);

    $response = $this->get(route('bali-now.show', $article->slug));

    $response->assertOk()
        ->assertSee('data-itinerary-gallery-more', false)
        ->assertSee('Show 2 more photos')
        ->assertSee('data-itinerary-lightbox', false);
    preg_match_all('/<a\b(?=[^>]*\bdata-itinerary-photo\b)[^>]*>/i', $response->getContent(), $photoLinks);
    $initiallyVisiblePhotos = array_filter($photoLinks[0], fn (string $photoLink) => ! preg_match('/\shidden(?:\s|=|>)/i', $photoLink));

    expect($initiallyVisiblePhotos)->toHaveCount(5);
});

test('existing article thumbnails are retained in the gallery during migration', function () {
    $migration = require database_path('migrations/2026_12_15_033625_add_gallery_to_guide_articles_table.php');
    $migration->down();
    $id = DB::table('guide_articles')->insertGetId([
        'title' => 'Existing Guide',
        'slug' => 'existing-guide',
        'body' => '<p>Guide content</p>',
        'thumbnail' => 'bali-now/thumbnails/old.jpg',
    ]);

    $migration->up();
    $article = GuideArticle::query()->findOrFail($id);
    expect($article->thumbnail)->toBe('bali-now/thumbnails/old.jpg')
        ->and($article->gallery)->toBe(['bali-now/thumbnails/old.jpg']);
});
