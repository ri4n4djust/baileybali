<?php

use App\Models\AirportTransfer;
use App\Models\CatalogCategory;
use App\Models\CatalogTag;
use App\Models\Daytrip;
use App\Models\Destination;
use App\Models\Region;
use App\Models\TourActivity;
use App\Services\BookableProductCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('tour activity itinerary is displayed on the detail page', function () {
    $destination = Destination::query()->create([
        'name' => 'Ubud',
        'slug' => 'ubud-itinerary',
        'is_active' => true,
    ]);

    $activity = TourActivity::query()->create([
        'destination_id' => $destination->id,
        'title' => 'Ubud Cooking Class',
        'slug' => 'ubud-cooking-class',
        'price' => 35,
        'itinerary' => [
            [
                'time' => '09:00',
                'title' => 'Market visit',
                'description' => 'Explore a traditional local market.',
            ],
            [
                'time' => '11:00',
                'title' => 'Cooking session',
                'description' => 'Prepare and enjoy Balinese dishes.',
            ],
        ],
        'is_active' => true,
    ]);

    $this->get(route('products.show', [
        'type' => 'tour-activity',
        'slug' => $activity->slug,
    ]))
        ->assertOk()
        ->assertSee('Itinerary')
        ->assertSee('Market visit')
        ->assertSee('Explore a traditional local market.')
        ->assertSee('Cooking session')
        ->assertSee('11:00');
});

test('tour activities support participant pricing tiers like daytrips', function () {
    $destination = Destination::query()->create([
        'name' => 'Ubud',
        'slug' => 'ubud-pricing',
        'is_active' => true,
    ]);

    $activity = TourActivity::query()->create([
        'destination_id' => $destination->id,
        'title' => 'Ubud Group Tour',
        'slug' => 'ubud-group-tour',
        'price' => 100,
        'pricing_tiers' => [
            ['min_people' => 1, 'max_people' => 2, 'discount_percentage' => 0],
            ['min_people' => 3, 'max_people' => 5, 'discount_percentage' => 20],
        ],
        'is_active' => true,
    ]);

    $catalog = app(BookableProductCatalog::class);

    expect($catalog->priceForParticipants($activity, 2))->toBe('100.00')
        ->and($catalog->priceForParticipants($activity, 4))->toBe('80.00');
});

test('home page separates destination and experience catalog links', function () {
    Destination::query()->create([
        'name' => 'Ubud',
        'slug' => 'ubud',
        'is_featured' => true,
        'is_active' => true,
    ]);

    $this->get(route('catalog.index'))
        ->assertOk()
        ->assertSee(route('destinations.index'), false)
        ->assertSee('Explore all experiences', false)
        ->assertSee(route('catalog.all'), false);

    $this->get(route('destinations.index'))
        ->assertOk()
        ->assertSee('Explore all destinations')
        ->assertSee(route('destinations.show', ['destination' => 'ubud']), false);
});

test('the home page renders the catalog search modal', function () {
    $this->get(route('catalog.index'))
        ->assertOk()
        ->assertSee('Search experiences')
        ->assertSee('data-catalog-search-dialog', false)
        ->assertSee('data-open-catalog-search', false)
        ->assertSee(route('catalog.all'), false);
});

test('home tag filters show only active products with the selected active tag', function () {
    $adventure = CatalogTag::factory()->create(['name' => 'Adventure', 'slug' => 'adventure', 'is_active' => true]);
    $culture = CatalogTag::factory()->create(['name' => 'Culture', 'slug' => 'culture', 'is_active' => true]);
    $inactiveTag = CatalogTag::factory()->create(['name' => 'Hidden', 'slug' => 'hidden', 'is_active' => false]);

    foreach ([
        ['title' => 'Adventure Trip', 'slug' => 'adventure-trip', 'catalog_tags' => [$adventure->slug], 'is_active' => true],
        ['title' => 'Culture Trip', 'slug' => 'culture-trip', 'catalog_tags' => [$culture->slug], 'is_active' => true],
        ['title' => 'Inactive Tag Trip', 'slug' => 'inactive-tag-trip', 'catalog_tags' => [$inactiveTag->slug], 'is_active' => true],
        ['title' => 'Inactive Trip', 'slug' => 'inactive-trip', 'catalog_tags' => [$adventure->slug], 'is_active' => false],
        ['title' => 'Untagged Trip', 'slug' => 'untagged-trip', 'catalog_tags' => [], 'is_active' => true],
    ] as $attributes) {
        Daytrip::query()->create($attributes + ['price' => 50]);
    }

    $this->get(route('catalog.index'))
        ->assertOk()
        ->assertViewHas('taggedProducts', fn ($products): bool => $products->pluck('slug')->sort()->values()->all() === ['adventure-trip', 'culture-trip'])
        ->assertSee('Adventure')
        ->assertSee('Culture')
        ->assertDontSee('>Hidden<', false);

    $this->get(route('catalog.index', ['tag' => 'adventure']))
        ->assertOk()
        ->assertViewHas('selectedTag', 'adventure')
        ->assertViewHas('taggedProducts', fn ($products): bool => $products->pluck('slug')->all() === ['adventure-trip']);

    $this->get(route('catalog.index', ['tag' => 'hidden']))
        ->assertNotFound();
});

test('the home page displays images from the public slide folder', function () {
    Storage::fake('public');
    Storage::disk('public')->put('slide/2.webp', 'image');
    Storage::disk('public')->put('slide/1.JPG', 'image');
    Storage::disk('public')->put('slide/notes.txt', 'not an image');
    Storage::disk('public')->put('slide/nested/3.jpg', 'image');

    $this->get(route('catalog.index'))
        ->assertOk()
        ->assertSeeInOrder(['/storage/slide/1.JPG', '/storage/slide/2.webp'], false)
        ->assertDontSee('/storage/slide/notes.txt', false)
        ->assertDontSee('/storage/slide/nested/3.jpg', false)
        ->assertSee('data-hero-slideshow-toggle', false);
});

test('the home page keeps its fallback background without slide images', function () {
    Storage::fake('public');

    $this->get(route('catalog.index'))
        ->assertOk()
        ->assertSee('bg-emerald-950', false)
        ->assertDontSee('data-hero-slide ', false)
        ->assertDontSee('data-hero-slideshow-toggle', false);
});

test('the complete catalog filters experiences by keyword and retains the travel date', function () {
    $ubud = Destination::query()->create([
        'name' => 'Ubud',
        'slug' => 'ubud',
        'is_active' => true,
    ]);
    $canggu = Destination::query()->create([
        'name' => 'Canggu',
        'slug' => 'canggu',
        'is_active' => true,
    ]);

    TourActivity::query()->create([
        'destination_id' => $ubud->id,
        'title' => 'Ubud Village Tour',
        'slug' => 'ubud-village-tour',
        'price' => 850000,
        'is_active' => true,
    ]);
    TourActivity::query()->create([
        'destination_id' => $canggu->id,
        'title' => 'Canggu Surf Lesson',
        'slug' => 'canggu-surf-lesson',
        'price' => 650000,
        'is_active' => true,
    ]);
    $selectedDate = now()->addWeek()->toDateString();

    $this->get(route('catalog.all', [
        'q' => 'Ubud',
        'date' => $selectedDate,
    ]))
        ->assertOk()
        ->assertSee('Ubud Village Tour')
        ->assertDontSee('/products/tour-activity/canggu-surf-lesson', false)
        ->assertSee('value="'.$selectedDate.'"', false)
        ->assertSee('date='.$selectedDate, false);
});

test('the complete catalog filters special offers by region and feature tags', function () {
    $ubud = Destination::query()->create([
        'name' => 'Ubud',
        'slug' => 'ubud-featured',
        'region_id' => Region::factory()->create(['name' => 'Gianyar'])->id,
        'is_featured' => true,
        'is_active' => true,
    ]);
    $canggu = Destination::query()->create([
        'name' => 'Canggu',
        'slug' => 'canggu-region',
        'region_id' => Region::factory()->create(['name' => 'Badung'])->id,
        'is_featured' => false,
        'is_active' => true,
    ]);

    TourActivity::query()->create([
        'destination_id' => $ubud->id,
        'title' => 'Ubud Special Tour',
        'slug' => 'ubud-special-tour',
        'price' => 900000,
        'catalog_tags' => ['feature', 'special-offer'],
        'pricing_tiers' => [
            ['min_people' => 2, 'max_people' => 4, 'discount_percentage' => 10],
        ],
        'is_active' => true,
    ]);
    TourActivity::query()->create([
        'destination_id' => $canggu->id,
        'title' => 'Canggu Regular Tour',
        'slug' => 'canggu-regular-tour',
        'price' => 700000,
        'is_active' => true,
    ]);

    $this->get(route('catalog.all', [
        'tag' => 'special-offer',
        'region' => 'Gianyar',
    ]))
        ->assertOk()
        ->assertSee('Ubud Special Tour')
        ->assertDontSee('/products/tour-activity/canggu-regular-tour', false)
        ->assertSee('Special Offer')
        ->assertSee('<span class="text-xs font-bold text-rose-700">Special Offer</span>', false);

    $this->get(route('catalog.all', [
        'tag' => 'feature',
    ]))
        ->assertOk()
        ->assertSee('Ubud Special Tour')
        ->assertDontSee('/products/tour-activity/canggu-regular-tour', false)
        ->assertSee('<span class="text-xs font-bold text-rose-700">Feature</span>', false);
});

test('catalog category filters separate tour activities from day trips', function () {
    $destination = Destination::query()->create([
        'name' => 'Category Test',
        'slug' => 'category-test',
        'is_active' => true,
    ]);

    TourActivity::query()->create([
        'destination_id' => $destination->id,
        'title' => 'Category Tour Activity',
        'slug' => 'category-tour-activity',
        'price' => 400000,
        'is_active' => true,
    ]);
    Daytrip::query()->create([
        'title' => 'Category Day Trip',
        'slug' => 'category-day-trip',
        'price' => 600000,
        'is_active' => true,
    ]);

    $this->get(route('catalog.all', ['type' => 'tour-activity']))
        ->assertOk()
        ->assertSee('Category Tour Activity')
        ->assertDontSee('/products/daytrip/category-day-trip', false);

    $this->get(route('catalog.all', ['type' => 'daytrip']))
        ->assertOk()
        ->assertSee('Category Day Trip')
        ->assertDontSee('/products/tour-activity/category-tour-activity', false);
});

test('category search combines with product type and tag and ignores inactive categories', function () {
    $adventure = CatalogCategory::factory()->create(['name' => 'Adventure', 'slug' => 'adventure']);
    $culture = CatalogCategory::factory()->create(['name' => 'Culture', 'slug' => 'culture']);
    $inactive = CatalogCategory::factory()->create(['name' => 'Hidden Category', 'slug' => 'hidden-category', 'is_active' => false]);
    $destination = Destination::query()->create(['name' => 'Ubud', 'slug' => 'ubud-categories', 'is_active' => true]);
    $activity = TourActivity::query()->create([
        'destination_id' => $destination->id,
        'title' => 'River Rafting',
        'slug' => 'river-rafting',
        'price' => 50,
        'catalog_tags' => ['popular'],
        'is_active' => true,
    ]);
    $activity->categories()->attach([$adventure->id, $culture->id, $inactive->id]);
    $daytrip = Daytrip::query()->create([
        'title' => 'Island Tour', 'slug' => 'island-tour', 'price' => 100, 'is_active' => true,
    ]);
    $daytrip->categories()->attach($adventure);

    $this->get(route('catalog.all', ['category' => 'adventure']))
        ->assertOk()
        ->assertSee('/products/tour-activity/river-rafting', false)
        ->assertSee('/products/daytrip/island-tour', false)
        ->assertDontSee('Hidden Category');

    $this->get(route('catalog.all', ['category' => 'culture', 'type' => 'tour-activity', 'tag' => 'popular']))
        ->assertOk()
        ->assertSee('/products/tour-activity/river-rafting', false)
        ->assertDontSee('/products/daytrip/island-tour', false)
        ->assertSee('name="category" value="culture"', false);

    $this->get(route('catalog.all', ['q' => 'Culture']))
        ->assertOk()
        ->assertSee('/products/tour-activity/river-rafting', false)
        ->assertDontSee('/products/daytrip/island-tour', false);

    $this->get(route('catalog.all', ['category' => 'hidden-category']))
        ->assertOk()
        ->assertDontSee('/products/tour-activity/river-rafting', false);
});

test('the catalog shows five columns, twelve items, and load more beyond twelve', function () {
    $destination = Destination::query()->create([
        'name' => 'Test Destination',
        'slug' => 'test-destination',
        'is_active' => true,
    ]);

    foreach (range(1, 13) as $number) {
        TourActivity::query()->create([
            'destination_id' => $destination->id,
            'title' => "Catalog Test {$number}",
            'slug' => "catalog-test-{$number}",
            'price' => 100000,
            'is_active' => true,
        ]);
    }

    $this->get(route('catalog.all'))
        ->assertOk()
        ->assertSee('xl:grid-cols-5', false)
        ->assertSee('data-catalog-index="12"', false)
        ->assertSee('data-catalog-index="13"', false)
        ->assertSee('hidden', false)
        ->assertSee('Load More');
});

test('catalog tags from the database drive custom catalog filters', function () {
    $customTag = CatalogTag::query()->create([
        'name' => 'Hidden Gem',
        'slug' => 'hidden-gem',
        'sort_order' => 60,
        'is_active' => true,
    ]);
    $destination = Destination::query()->create([
        'name' => 'Sidemen',
        'slug' => 'sidemen-hidden-gem',
        'region_id' => Region::factory()->create(['name' => 'Karangasem'])->id,
        'is_active' => true,
    ]);

    TourActivity::query()->create([
        'destination_id' => $destination->id,
        'title' => 'Sidemen Nature Walk',
        'slug' => 'sidemen-nature-walk',
        'price' => 500000,
        'catalog_tags' => [$customTag->slug],
        'is_active' => true,
    ]);

    $this->get(route('catalog.all'))
        ->assertOk()
        ->assertSee('<span class="text-xs font-bold text-rose-700">Hidden Gem</span>', false);

    $this->get(route('catalog.all', ['tag' => 'hidden-gem']))
        ->assertOk()
        ->assertSee('Hidden Gem')
        ->assertSee('Sidemen Nature Walk')
        ->assertSee('<span class="text-xs font-bold text-rose-700">Hidden Gem</span>', false);
});

test('the product booking form receives the selected catalog date', function () {
    $destination = Destination::query()->create([
        'name' => 'Nusa Penida',
        'slug' => 'nusa-penida',
        'is_active' => true,
    ]);
    $product = TourActivity::query()->create([
        'destination_id' => $destination->id,
        'title' => 'West Nusa Penida',
        'slug' => 'west-nusa-penida',
        'price' => 950000,
        'is_active' => true,
    ]);
    $selectedDate = now()->addWeek()->toDateString();

    $this->get(route('products.show', [
        'type' => 'tour-activity',
        'slug' => $product->slug,
        'date' => $selectedDate,
    ]))
        ->assertOk()
        ->assertSee('value="'.$selectedDate.'"', false);
});

test('destination detail recommends catalog experiences and transfers', function () {
    $destination = Destination::query()->create([
        'name' => 'Ubud',
        'slug' => 'ubud',
        'region_id' => Region::factory()->create(['name' => 'Gianyar'])->id,
        'description' => '<h2>Culture</h2><p>Explore temples and rice terraces.</p>',
        'is_featured' => true,
        'is_active' => true,
    ]);

    TourActivity::query()->create([
        'destination_id' => $destination->id,
        'title' => 'Ubud Temple Tour',
        'slug' => 'ubud-temple-tour',
        'price' => 25,
        'is_active' => true,
    ]);

    Daytrip::query()->create([
        'title' => 'Ubud Full Day',
        'slug' => 'ubud-full-day',
        'price' => 50,
        'is_active' => true,
    ]);

    AirportTransfer::query()->create([
        'title' => 'Airport to Ubud',
        'slug' => 'airport-to-ubud-detail',
        'transfer_type' => AirportTransfer::TYPE_AIRPORT_PICKUP,
        'origin' => 'Ngurah Rai Airport',
        'destination_area' => 'Ubud',
        'vehicle_type' => 'Toyota Avanza',
        'max_passengers' => 4,
        'max_luggage' => 2,
        'one_way_price' => 25,
        'return_price' => 35,
        'is_active' => true,
    ]);

    $this->get(route('destinations.show', ['destination' => $destination->slug]))
        ->assertOk()
        ->assertSee('Ubud')
        ->assertSee('Culture')
        ->assertSee('Ubud Temple Tour')
        ->assertSee('Airport to Ubud')
        ->assertSee('Recommended Experiences')
        ->assertSee('Recommended Transfers')
        ->assertSee('data-table-of-contents', false);
});
