<?php

use App\Models\AirportTransfer;
use App\Models\Daytrip;
use App\Models\Destination;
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
        'region' => 'Gianyar',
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
